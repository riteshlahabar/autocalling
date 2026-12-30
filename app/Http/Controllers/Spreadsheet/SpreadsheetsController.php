<?php

namespace App\Http\Controllers\Spreadsheet;

use App\Http\Controllers\Controller;
use App\Models\Caller;
use App\Models\RawData;
use App\Services\GoogleDriveService;
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;

class SpreadsheetsController extends Controller
{
    public function index(Request $request, GoogleDriveService $drive)
    {
        $perPage = (int) ($request->input('per_page', 10));
        $q = trim((string) $request->query('q', ''));

        $callers = Caller::query()
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('mobile_number', 'like', "%{$q}%");
                });
            })
            ->withCount(['rawData as pending_contacts' => fn($q) => $q->pending()])
            ->orderByDesc('id')
            ->paginate($perPage);

        $driveFiles = $drive->listSpreadsheets(200)['files'] ?? [];

        return view('spreadsheets.index', compact('callers', 'driveFiles'));
    }

    public function store(Request $request)
{
    $data = $request->validate([
        'caller_id' => ['required', 'integer', 'exists:callers,id'],
        'spreadsheet_id' => ['required', 'string', 'max:255'],
        'tab_title' => ['required', 'string', 'max:191'],
    ]);

    try {
        // Delete existing data
        RawData::where('caller_id', $data['caller_id'])
               ->where('spreadsheet_id', $data['spreadsheet_id'])
               ->where('tab_title', $data['tab_title'])
               ->delete();

        // Load fresh data
        $result = $this->loadSpreadsheetData($data, new GoogleSheetsService());

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'warnings' => $result['warnings'] ?? [],
        ]);

    } catch (\Exception $e) {
        \Log::error('Spreadsheet load error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

private function loadSpreadsheetData(array $data, GoogleSheetsService $sheets): array
{
    $range = "{$data['tab_title']}!A:C";  // ✅ Only A, B, C (Name, Address, Number)
    $rows = $sheets->readRange($data['spreadsheet_id'], $range);

    if (empty($rows)) {
        throw new \Exception('No data found in spreadsheet');
    }

    $imported = 0;
    $skipped = 0;
    $modifiedNumbers = [];
    $warnings = [];

    // ✅ NO HEADER - Start from row 1 (index 0)
    foreach ($rows as $index => $row) {
        $rowNumber = $index + 1;
        
        $name = trim((string) ($row[0] ?? ''));        // Column A
        $address = trim((string) ($row[1] ?? ''));     // Column B
        $number = trim((string) ($row[2] ?? ''));      // Column C

        // Skip ONLY if number is missing
if ($number === '') {
    \Log::warning('Row skipped: missing number', [
        'row_number' => $rowNumber,
        'name' => $name,
        'address' => $address,
    ]);
    $warnings[] = "Row {$rowNumber}: Missing number - skipped";
    $skipped++;
    continue;
}

        

        // ✅ CLEAN & VALIDATE NUMBER
        $originalNumber = $number;
        
        // Remove all non-digits
        $number = preg_replace('/\D/', '', $number);

        

        // ✅ Track modified numbers (had leading zero)
        if ($originalNumber !== $number && str_starts_with($originalNumber, '0')) {
            $modifiedNumbers[] = "Row {$rowNumber}: {$originalNumber} → {$number}";
        }

        // Insert into raw_data
        try {
            RawData::create([
                'caller_id' => $data['caller_id'],
                'spreadsheet_id' => $data['spreadsheet_id'],
                'tab_title' => $data['tab_title'],
                'name' => $name,
                'address' => $address ?: null,
                'number' => $number,
                'status' => 'pending',
                'attempts' => 0,
            ]);

            $imported++;

        } catch (\Exception $e) {
            $warnings[] = "Row {$rowNumber}: Failed to save - " . $e->getMessage();
            $skipped++;
        }
    }

    // Build response message
    $message = "✅ Loaded {$imported} contacts";
    
    if ($skipped > 0) {
        $message .= " ({$skipped} skipped)";
    }

    if (!empty($modifiedNumbers)) {
        $message .= "\n⚠️ " . count($modifiedNumbers) . " numbers had leading zeros removed";
    }

    return [
        'message' => $message,
        'warnings' => array_merge($warnings, $modifiedNumbers),
        'imported' => $imported,
        'skipped' => $skipped,
    ];
}


    public function fetchTabs(Request $request, GoogleSheetsService $sheets)
{
    $spreadsheetId = $request->input('spreadsheet_id');
    $titles = $sheets->listTabs($spreadsheetId);
    return response()->json(['tabs' => $titles]);
}
}
