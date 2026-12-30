<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RawData;
use App\Models\CallResult;
use App\Services\SheetDialerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DialerApiController extends Controller
{
    /**
     * GET /api/dial/next
     * Returns next number with retry priority
     */
    public function nextNumber(Request $request, SheetDialerService $logic)
    {
        $callerId = $request->user()->id;

        // 1) Priority: Due retries first
        $due = $logic->dueRetriesFirst($callerId);
        if ($due) {
            return response()->json([
                'success' => true,
                'data' => [
                    'raw_data_id' => $due['raw_data_id'],
                    'name' => $due['name'],
                    'number' => $due['number'],
                    'type' => 'retry',
                ],
            ], 200);
        }

        // 2) Next pending contact
        $next = $logic->computeNextBlank($callerId);
        if ($next) {
            return response()->json([
                'success' => true,
                'data' => [
                    'raw_data_id' => $next['raw_data_id'],
                    'name' => $next['name'],
                    'number' => $next['number'],
                    'type' => 'new',
                ],
            ], 200);
        }

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'No contacts available to dial',
        ], 200);
    }

    /**
     * GET /api/sheets/rows/assigned
     * Returns all assigned contacts (unlimited by default)
     */
    public function sheetRowsAssigned(Request $request)
    {
        $callerId = $request->user()->id;
        $onlyBlank = $request->boolean('only_blank', true);
        $rowsLimit = (int) $request->query('rows_limit', 0); // 0 = unlimited

        $query = RawData::where('caller_id', $callerId)->orderBy('id');

        if ($onlyBlank) {
            $query->pending();
        }

        if ($rowsLimit > 0) {
            $query->limit($rowsLimit);
        }

        $contacts = $query->get();

        $data = $contacts->map(fn($c) => [
            'rowIndex' => $c->id,
            'name' => $c->name ?? '',
            'number' => $c->number ?? '',
            'status' => $c->status ?? '',
            'attempts' => $c->attempts ?? 0,
            'next_attempt_at' => $c->next_attempt_at?->toIso8601String(),
        ])->values()->toArray();

        $serviceDay = Carbon::today(config('app.timezone', 'Asia/Kolkata'))->toDateString();
        
        // Get today's summary from call_results
        $summary = CallResult::where('caller_id', $callerId)
            ->where('service_day', $serviceDay)
            ->first();

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'total_assigned' => RawData::where('caller_id', $callerId)->count(),
                'pending_count' => RawData::where('caller_id', $callerId)->pending()->count(),
                'due_retries' => RawData::where('caller_id', $callerId)->dueAttempts()->count(),
                'dialed_today' => $summary->dialed_calls ?? 0,
                'connected_today' => $summary->connected_calls ?? 0,
                'returned_count' => count($data),
                'rows_limit' => $rowsLimit === 0 ? 'unlimited' : $rowsLimit,
                'service_day' => $serviceDay,
            ],
        ], 200);
    }

    /**
     * POST /api/dial/result
     * Records call result and updates daily summary automatically
     */
    public function reportResult(Request $request, SheetDialerService $logic)
    {
        $validated = $request->validate([
            'raw_data_id' => ['required', 'integer', 'exists:raw_data,id'],
            'status' => ['required', 'string'],
            'duration_sec' => ['nullable', 'integer', 'min:0'],
            'ended_at' => ['nullable', 'date'],
        ]);

        $callerId = $request->user()->id;
        $rawDataId = $validated['raw_data_id'];
        $status = $validated['status'];
        $durationSec = $validated['duration_sec'] ?? 0;

        try {
            DB::beginTransaction();

            // 1) Verify contact belongs to this caller
            $contact = RawData::where('id', $rawDataId)
                ->where('caller_id', $callerId)
                ->firstOrFail();

            // 2) Update raw_data with call result and schedule retry
            $logic->scheduleRetry($rawDataId, $status);

            // Update last_called_at timestamp
            $contact->update([
                'last_called_at' => $validated['ended_at'] ?? now(),
                'last_duration_sec' => $durationSec,
            ]);

            // 3) Determine if call was connected
            $connectedStatuses = [
                'Connected', 'Not Interested', 'Interested', 
                'Call Back', 'Intro Call', 'Demo', 'Send Info'
            ];
            $isConnected = in_array($status, $connectedStatuses, true);

            // Determine if lead/closure
            $isLead = in_array($status, ['Interested', 'Intro Call', 'Demo'], true);
            $isClosure = in_array($status, ['Closure', 'Closed', 'Deal Closed'], true);

            // 4) Update call_results (daily summary) - ATOMIC UPSERT
            $serviceDay = today()->toDateString();
            $now = now();

            DB::table('call_results')->upsert(
                [[
                    'caller_id' => $callerId,
                    'service_day' => $serviceDay,
                    'dialed_calls' => 1,
                    'connected_calls' => $isConnected ? 1 : 0,
                    'leads' => $isLead ? 1 : 0,
                    'closures' => $isClosure ? 1 : 0,
                    'total_call_time' => $durationSec,
                    'avg_duration' => $durationSec,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['caller_id', 'service_day'], // Unique constraint
                [
                    // On conflict (record exists), increment counters
                    'dialed_calls' => DB::raw('dialed_calls + 1'),
                    'connected_calls' => DB::raw('connected_calls + ' . ($isConnected ? 1 : 0)),
                    'leads' => DB::raw('leads + ' . ($isLead ? 1 : 0)),
                    'closures' => DB::raw('closures + ' . ($isClosure ? 1 : 0)),
                    'total_call_time' => DB::raw('total_call_time + ' . $durationSec),
                    'avg_duration' => DB::raw('ROUND(total_call_time / dialed_calls, 2)'),
                    'updated_at' => $now,
                ]
            );

            DB::commit();

            // 5) Fetch updated summary
            $summary = CallResult::where('caller_id', $callerId)
                ->where('service_day', $serviceDay)
                ->first();

            // 6) Get next contact for auto-advance
            $nextContact = $logic->dueRetriesFirst($callerId) ?? $logic->computeNextBlank($callerId);

            return response()->json([
                'success' => true,
                'message' => 'Call result recorded successfully',
                'daily_summary' => [
                    'total_dialed' => $summary->dialed_calls,
                    'connected' => $summary->connected_calls,
                    'leads' => $summary->leads,
                    'closures' => $summary->closures,
                    'avg_duration_sec' => (float) $summary->avg_duration,
                    'total_call_time_sec' => $summary->total_call_time,
                    'pending' => RawData::where('caller_id', $callerId)->pending()->count(),
                    'service_day' => $serviceDay,
                ],
                'next_contact' => $nextContact,
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Contact not found or not assigned to you',
            ], 404);

        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('reportResult failed', [
                'caller_id' => $callerId,
                'raw_data_id' => $rawDataId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to record call result',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * GET /api/history
     * Returns call history from raw_data table (contacts that were called)
     */
    public function callhistory(Request $request)
    {
        $callerId = $request->user()->id;
        $date = $request->query('date', today()->toDateString());
        $perPage = (int) $request->query('per_page', 50);
        $status = $request->query('status');   // Interested, Send Info, etc.
$search = $request->query('search');   // name or number


        // Get called contacts from raw_data
        $query = RawData::where('caller_id', $callerId);
            $query->whereNotNull('status')
      ->where('status', '!=', '')
      ->whereDate('last_called_at', $date);
      
      if (!empty($status)) {
    $query->where('status', $status);
}

if (!empty($search)) {
    $query->where(function ($q) use ($search) {
        $q->where('name', 'LIKE', "%{$search}%")
          ->orWhere('number', 'LIKE', "%{$search}%");
    });
}

$history = $query
    ->orderByDesc('last_called_at')
    ->paginate($perPage);

        $data = $history->map(fn($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'number' => $c->number,
            'status' => $c->status,
            'notes' => $c->notes ?: 'NA',
            'attempts' => $c->attempts,
            'duration_sec' => $c->last_duration_sec ?? 0,
            'called_at' => $c->last_called_at
    ? $c->last_called_at->timezone('Asia/Kolkata')->toIso8601String()
    : null,

        ]);

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
                'date' => $date,
            ],
        ], 200);
    }

    public function updateHistoryNotes(Request $request, RawData $rawData)
    {
        $callerId = $request->user()->id;

        if ((int) $rawData->caller_id !== (int) $callerId) {
            return response()->json([
                'success' => false,
                'message' => 'Call history record not found',
            ], 404);
        }

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $notes = trim((string) ($data['notes'] ?? ''));
        $notes = $notes === '' ? 'NA' : $notes;

        $rawData->update([
            'notes' => $notes,
        ]);

        $latestAuditId = DB::table('call_status_audits')
            ->where('raw_data_id', $rawData->id)
            ->where('caller_id', $callerId)
            ->orderByDesc('ended_at')
            ->orderByDesc('id')
            ->value('id');

        if ($latestAuditId) {
            DB::table('call_status_audits')
                ->where('id', $latestAuditId)
                ->update([
                    'notes' => $notes,
                    'updated_at' => now(),
                ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notes updated successfully',
            'data' => [
                'id' => $rawData->id,
                'notes' => $notes,
            ],
        ], 200);
    }
}
