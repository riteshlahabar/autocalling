<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        // Get overall call statistics
        $metrics = DB::table('calls')
            ->selectRaw('COUNT(*) as total, SUM(received=1) as received, SUM(received=0) as not_received, AVG(duration_seconds) as avg_dur')
            ->first();

        // Get user performance statistics
        $byUser = DB::table('users')
            ->leftJoin('calls', 'calls.user_id', '=', 'users.id')
            ->select(
                'users.id',
                'users.name',
                DB::raw('COUNT(calls.id) as total_calls'),
                DB::raw('SUM(calls.received=1) as received_calls'),
                DB::raw('SUM(calls.received=0) as not_received_calls'),
                DB::raw('COALESCE(AVG(calls.duration_seconds), 0) as avg_duration')
            )
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_calls')
            ->limit(10)
            ->get();

        return response()->json([
            'total' => $metrics->total ?? 0,
            'received' => $metrics->received ?? 0,
            'not_received' => $metrics->not_received ?? 0,
            'avg_dur' => $metrics->avg_dur ?? 0,
            'by_user' => $byUser
        ]);
    }
}