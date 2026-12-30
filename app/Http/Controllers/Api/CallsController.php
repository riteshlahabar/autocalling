<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Call;

class CallsController extends Controller
{
    public function index(Request $request)
    {
        $query = Call::with('user');

        // Filter by user
        if ($request->has('user_id') && $request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('occurred_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->where('occurred_at', '<=', $request->end_date);
        }

        $page = $request->get('page', 1);
        $limit = $request->get('limit', 20);

        $calls = $query->orderBy('occurred_at', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'data' => $calls->items(),
            'meta' => [
                'current_page' => $calls->currentPage(),
                'last_page' => $calls->lastPage(),
                'per_page' => $calls->perPage(),
                'total' => $calls->total(),
            ]
        ]);
    }

    public function stats(Request $request)
    {
        $query = Call::query();

        // Apply same filters as index
        if ($request->has('user_id') && $request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('start_date') && $request->start_date) {
            $query->where('occurred_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->where('occurred_at', '<=', $request->end_date);
        }

        $stats = $query->selectRaw('
            COUNT(*) as total,
            SUM(received = 1) as connected,
            SUM(received = 0) as not_connected,
            AVG(duration_seconds) as average_duration,
            MAX(duration_seconds) as max_duration,
            MIN(duration_seconds) as min_duration
        ')->first();

        return response()->json([
            'total' => $stats->total ?? 0,
            'connected' => $stats->connected ?? 0,
            'not_connected' => $stats->not_connected ?? 0,
            'average_duration' => $stats->average_duration ?? 0,
            'max_duration' => $stats->max_duration ?? 0,
            'min_duration' => $stats->min_duration ?? 0,
        ]);
    }
}