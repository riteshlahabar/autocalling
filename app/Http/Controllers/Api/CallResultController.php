<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CallResult;
use Carbon\Carbon;

class CallResultController extends Controller
{
    /**
     * 📊 Daily Call Results (Admin / Reports)
     * replaces DialerDailySummary
     */
    public function daily(Request $request)
    {
        $day = $request->date('date')?->toDateString()
            ?? Carbon::now(config('app.timezone'))->toDateString();

        $rows = CallResult::with('caller:id,name')
            ->where('service_day', $day)
            ->orderByDesc('dialed_calls')
            ->paginate(50);

        $data = $rows->getCollection()->map(function ($r) {
            return [
                'caller_id'        => $r->caller_id,
                'caller_name'      => optional($r->caller)->name ?? ('Caller '.$r->caller_id),
                'service_day'      => $r->service_day,
                'dialed_calls'     => $r->dialed_calls,
                'connected_calls'  => $r->connected_calls,
                'leads'            => $r->leads,
                'total_duration'   => $r->total_call_time,
                'avg_duration'     => $r->dialed_calls
                    ? round($r->total_call_time / $r->dialed_calls, 2)
                    : 0,
                'status'           => $r->status,
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'date'  => $day,
                'page'  => $rows->currentPage(),
                'pages' => $rows->lastPage(),
            ],
        ], 200);
    }

    /**
     * 📱 Dialer Screen (Flutter)
     * fast, single-row response
     */
    public function today(Request $request)
    {
        $callerId = $request->user()->caller_id;

        $day = Carbon::now(config('app.timezone'))->toDateString();

        $row = CallResult::where('caller_id', $callerId)
            ->where('service_day', $day)
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'dialed_calls'    => $row?->dialed_calls ?? 0,
                'connected_calls' => $row?->connected_calls ?? 0,
                'leads'           => $row?->leads ?? 0,
                'total_call_time' => $row?->total_call_time ?? 0,
                'avg_duration'    => $row?->avg_duration ?? 0,
            ],
        ], 200);
    }
}
