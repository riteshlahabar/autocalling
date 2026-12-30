<?php

namespace App\Http\Controllers\CallReports;

use App\Http\Controllers\Controller;
use App\Models\RawData;
use Illuminate\Http\Request;

class CallHistoryController extends Controller
{
    public function index(Request $request)
    {
       $query = RawData::query()->select('raw_data.*');


        // ✅ Exclude pending records (only show completed/failed/no-answer)
        $query->where('raw_data.status', '!=', 'pending');

        // ✅ Date filter (default = today)
if ($request->filled('from_date') || $request->filled('to_date')) {

    if ($request->filled('from_date')) {
        $query->whereDate('raw_data.updated_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
        $query->whereDate('raw_data.updated_at', '<=', $request->to_date);
    }

} else {
    $query->whereDate('raw_data.updated_at', now()->toDateString());
}



        // Filter by caller
        if ($request->filled('caller_id')) {
            $query->where('raw_data.caller_id', $request->caller_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Pagination with per_page
        $perPage = $request->input('per_page', 10);
        $calls = $query
    ->orderBy('raw_data.updated_at', 'asc')
    ->paginate($perPage)
    ->withQueryString();


        // Get all callers for dropdown
        $callers = \App\Models\Caller::orderBy('name')->get();
        
        $statuses = \App\Models\CallStatus::where('is_active', 1)
    ->orderBy('order')
    ->get();

        return view('reports.call-history', compact('calls', 'callers', 'statuses'));
    }
}
