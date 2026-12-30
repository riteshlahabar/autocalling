<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CallResult;
use App\Models\RawData;
use Illuminate\Http\Request;

class DialerStatsController extends Controller
{
    /**
     * GET /api/dialer/daily-stats
     * Returns today's statistics from call_results
     */
    public function today(Request $request)
    {
        $callerId = $request->user()->id;
        $date = $request->query('date', today()->toDateString());

        // Get daily summary from call_results
        $summary = CallResult::where('caller_id', $callerId)
            ->where('service_day', $date)
            ->first();

        // Calculate pending from raw_data
        $pending = RawData::where('caller_id', $callerId)->pending()->count();
        $totalAssigned = RawData::where('caller_id', $callerId)->count();
        $dueRetries = RawData::where('caller_id', $callerId)->dueAttempts()->count();

        return response()->json([
            'success' => true,
            'date' => $date,
            'total_assigned' => $totalAssigned,
            'dialed_today' => $summary->dialed_calls ?? 0,
            'connected' => $summary->connected_calls ?? 0,
            'leads' => $summary->leads ?? 0,
            'closures' => $summary->closures ?? 0,
            'pending' => $pending,
            'due_retries' => $dueRetries,
            'avg_duration_sec' => $summary ? (float) $summary->avg_duration : 0,
            'total_call_time_sec' => $summary->total_call_time ?? 0,
        ]);
    }
}
