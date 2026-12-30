<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CallStatus;
use App\Models\RawData;
use App\Models\CallStatusAudit;
use Illuminate\Http\Request;
use App\Models\CallResult;
use Carbon\Carbon;

class CallStatusController extends Controller
{
    // Fetch only selectable and active statuses for Flutter app popup
    public function index()
    {
        $statuses = CallStatus::where('is_active', true)
            ->where('is_selectable', true)
            ->orderBy('order')
            ->get(['id', 'name', 'label', 'icon', 'color', 'order']);

        return response()->json([
            'success' => true,
            'data' => $statuses,
        ]);
    }

    // Fetch all statuses (for management panel)
    public function all()
    {
        $statuses = CallStatus::orderBy('order')->get();

        return response()->json([
            'success' => true,
            'data' => $statuses,
        ]);
    }

    // Create new status
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:call_statuses,name',
            'label' => 'required|string',
            'icon' => 'nullable|string',
            'color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'order' => 'nullable|integer',
            'is_selectable' => 'nullable|boolean',
        ]);

        $status = CallStatus::create([
            'name' => strtoupper(str_replace(' ', '_', trim($request->name))),
            'label' => $request->label,
            'icon' => $request->icon,
            'color' => $request->color ?? '#000000',
            'order' => $request->order ?? (CallStatus::max('order') + 1),
            'is_active' => true,
            'is_selectable' => $request->is_selectable ?? true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $status,
        ], 201);
    }

    // Update status
    public function update(Request $request, int $id)
    {
        $status = CallStatus::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|unique:call_statuses,name,' . $id,
            'label' => 'sometimes|string',
            'icon' => 'sometimes|nullable|string',
            'color' => 'sometimes|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'order' => 'sometimes|integer',
            'is_active' => 'sometimes|boolean',
            'is_selectable' => 'sometimes|boolean',
        ]);

        // If name is being updated, normalize it
        if ($request->has('name')) {
            $request->merge([
                'name' => strtoupper(str_replace(' ', '_', trim($request->name)))
            ]);
        }

        $status->update($request->all());

        return response()->json([
            'success' => true,
            'data' => $status,
        ]);
    }

    // Soft delete status (mark as inactive)
    public function destroy(int $id)
    {
        $status = CallStatus::findOrFail($id);
        
        // Soft delete by marking inactive
        $status->update([
            'is_active' => false,
            'is_selectable' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status deactivated successfully',
        ]);
    }

    // Permanently delete status
    public function forceDelete(int $id)
    {
        $status = CallStatus::findOrFail($id);
        $status->delete();

        return response()->json([
            'success' => true,
            'message' => 'Status permanently deleted',
        ]);
    }

    // Restore deactivated status
    public function restore(int $id)
    {
        $status = CallStatus::findOrFail($id);
        
        $status->update([
            'is_active' => true,
            'is_selectable' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status restored successfully',
            'data' => $status,
        ]);
    }

    // Bulk update order
    public function updateOrder(Request $request)
    {
        $request->validate([
            'statuses' => 'required|array',
            'statuses.*.id' => 'required|exists:call_statuses,id',
            'statuses.*.order' => 'required|integer',
        ]);

        foreach ($request->statuses as $statusData) {
            CallStatus::where('id', $statusData['id'])
                ->update(['order' => $statusData['order']]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order updated successfully',
        ]);
    }

    // Submit call result
  public function submit(Request $req)
{
    $user = $req->user();

    $data = $req->validate([
        'raw_data_id'   => 'required|integer|exists:raw_data,id',
        'status'        => 'required|string',
        'notes'         => 'nullable|string|max:5000',
        'duration_sec'  => 'nullable|integer|min:0',
        'ended_at'      => 'nullable|date',
    ]);

    // 1️⃣ Validate status
    $statusName = strtoupper(str_replace(' ', '_', trim($data['status'])));

$statusRecord = CallStatus::where('name', $statusName)
    ->where('is_active', true)
    ->first();


    if (!$statusRecord) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid or inactive status',
        ], 422);
    }

    $rawData = RawData::findOrFail($data['raw_data_id']);
    
    // ❗ SAFETY CHECK: caller_id is REQUIRED for call_results
if (!$rawData->caller_id) {
    \Log::error('CallResult skipped: raw_data has no caller_id', [
        'raw_data_id' => $rawData->id,
    ]);

    return response()->json([
        'success' => false,
        'message' => 'Caller not assigned to this record',
    ], 422);
}


    $tz = config('app.timezone', 'UTC');
    $endedAt = isset($data['ended_at'])
        ? \Carbon\Carbon::parse($data['ended_at'], $tz)
        : \Carbon\Carbon::now($tz);

    $duration = (int) ($data['duration_sec'] ?? 0);
    $notes = trim((string) ($data['notes'] ?? ''));
    $notes = $notes === '' ? 'NA' : $notes;

    // 2️⃣ Create audit row (call history)
   $audit = CallStatusAudit::create([
    'caller_id'    => $rawData->caller_id, // ✅ FIXED
    'raw_data_id'  => $rawData->id,
    'status'       => $statusRecord->name,
    'notes'        => $notes,
    'duration_sec' => $duration,
    'ended_at'     => $endedAt,
]);


    // 3️⃣ UPDATE raw_data (🔥 THIS WAS MISSING)
    $rawData->update([
        'status'            => $statusRecord->name,
        'notes'             => $notes,
        'last_called_at'    => $endedAt,
        'last_duration_sec' => $duration,
    ]);
    
    // ===============================
// 📊 CALL RESULTS (PER DAY / PER CALLER)
// ===============================

$serviceDay = Carbon::now()->toDateString();

$callResult = CallResult::firstOrCreate(
    [
        'caller_id'   => $rawData->caller_id,
        'service_day' => $serviceDay,
    ],
    [
        'dialed_calls'    => 0,
        'connected_calls' => 0,
        'leads'           => 0,
        'total_call_time' => 0,
        'avg_duration'    => 0,
        'status'          => 'active',
    ]
);

// 🔹 Every call counts as dialed
$callResult->dialed_calls += 1;

// 🔹 Add duration of EVERY call
$callResult->total_call_time += $duration;

// 🔹 Connected calls (dynamic via DB flag)
if ($statusRecord->is_connected) {
    $callResult->connected_calls += 1;
}

// 🔹 Leads (dynamic via DB flag)
if ($statusRecord->is_lead) {
    $callResult->leads += 1;
}

// 🔹 Average duration (safe)
$callResult->avg_duration = $callResult->dialed_calls > 0
    ? round($callResult->total_call_time / $callResult->dialed_calls, 2)
    : 0;

$callResult->save();


    return response()->json([
        'success' => true,
        'message' => 'Call status submitted successfully',
        'data' => [
            'audit_id'     => $audit->id,
            'status'       => $statusRecord->name,
            'notes'        => $notes,
            'duration_sec' => $duration,
            'ended_at'     => $endedAt->toDateTimeString(),
        ],
    ]);
}

}
