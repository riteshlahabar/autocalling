<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Get the selected date (default to today)
        $date = $request->input('date', Carbon::today()->toDateString());
        $selectedDate = Carbon::parse($date);

        // Overall statistics for the selected date
        $statsQuery = DB::table('call_results')
            ->where('service_day', $selectedDate->toDateString())
            ->where('status', 'active')
            ->selectRaw('
                SUM(dialed_calls) as total_dialed,
                SUM(connected_calls) as total_connected,
                SUM(leads) as total_leads,
                SUM(closures) as total_closers
            ')
            ->first();

        // Convert stats to array with default values
        $stats = [
            'total_dialed' => $statsQuery->total_dialed ?? 0,
            'total_connected' => $statsQuery->total_connected ?? 0,
            'total_leads' => $statsQuery->total_leads ?? 0,
            'total_closers' => $statsQuery->total_closers ?? 0,
        ];

        // Get caller-wise performance for the selected date
        $callers = DB::table('callers')
            ->leftJoin('call_results', function($join) use ($selectedDate) {
                $join->on('call_results.caller_id', '=', 'callers.id')
                     ->where('call_results.service_day', $selectedDate->toDateString())
                     ->where('call_results.status', 'active');
            })
            ->select(
                'callers.id',
                'callers.name',
                DB::raw('COALESCE(call_results.dialed_calls, 0) as dialed_calls'),
                DB::raw('COALESCE(call_results.connected_calls, 0) as connected_calls'),
                DB::raw('COALESCE(call_results.leads, 0) as leads'),
                DB::raw('COALESCE(call_results.closures, 0) as closers'),
                DB::raw('COALESCE(call_results.total_call_time, 0) as total_call_seconds'),
                DB::raw('COALESCE(call_results.avg_duration, 0) as avg_duration_seconds')
            )
            ->groupBy('callers.id', 'callers.name', 'call_results.dialed_calls', 
                      'call_results.connected_calls', 'call_results.leads', 
                      'call_results.closures', 'call_results.total_call_time', 
                      'call_results.avg_duration')
            ->orderByDesc('dialed_calls')
            ->get()
            ->map(function($caller) {
                // Format total call time (HH:MM:SS)
                $totalSeconds = $caller->total_call_seconds ?? 0;
                $hours = floor($totalSeconds / 3600);
                $minutes = floor(($totalSeconds % 3600) / 60);
                $seconds = $totalSeconds % 60;
                
                $caller->total_call_time = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
                
                // Calculate average duration (Xm Ys)
                $avgSeconds = $caller->avg_duration_seconds ?? 0;
                $avgMinutes = floor($avgSeconds / 60);
                $avgSecs = floor($avgSeconds % 60);
                $caller->avg_duration = sprintf('%dm %ds', $avgMinutes, $avgSecs);
                
                // Check if active (updated in last 30 minutes)
                $caller->is_active = DB::table('call_results')
                    ->where('caller_id', $caller->id)
                    ->where('updated_at', '>=', Carbon::now()->subMinutes(30))
                    ->exists();
                
                return $caller;
            });

        return view('dashboard.index', compact('stats', 'callers', 'selectedDate'));
    }
}
