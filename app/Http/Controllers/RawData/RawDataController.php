<?php

namespace App\Http\Controllers\RawData;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\RawData;
use App\Models\Caller;


class RawDataController extends Controller
{
    public function index(Request $request)
    {
        $query = RawData::with('caller');

        // Filter by caller
        if ($request->filled('caller_id')) {
            $query->where('caller_id', $request->caller_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Search in name, address, number
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('number', 'like', "%{$search}%");
            });
        }

        // Export CSV
        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportCSV($query->get());
        }

        // Pagination
        $perPage = $request->input('per_page', 10);
        $rawData = $query
    ->orderBy('id', 'asc')   
    ->paginate($perPage);

        // Get all callers for dropdown
        $callers = Caller::orderBy('name')->get();
        
       // ✅ ADD THIS: fetch statuses dynamically
$statuses = \App\Models\CallStatus::where('is_active', 1)
    ->orderBy('order')
    ->get();

return view('rawdata.index', compact('rawData', 'callers', 'statuses'));
    }

    private function exportCSV($data)
    {
        $filename = 'raw-data-' . date('Y-m-d-His') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');
            
            // Header row
            fputcsv($file, ['ID', 'Name', 'Address', 'Number', 'Caller', 'Status', 'Attempts', 'Created']);

            // Data rows
            foreach ($data as $row) {
                fputcsv($file, [
                    $row->id,
                    $row->name,
                    $row->address,
                    $row->number,
                    $row->caller->name ?? 'Unknown',
                    $row->status,
                    $row->attempts,
                    $row->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
