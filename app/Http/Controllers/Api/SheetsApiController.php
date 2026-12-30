<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserSpreadsheet;
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;

class SheetsApiController extends Controller
{
    // GET /api/v1/sheets/{userSpreadsheet}/tabs/{title}/status-options
    public function statusOptions(Request $req, UserSpreadsheet $userSpreadsheet, string $title, GoogleSheetsService $sheets)
    {
        $this->authorize('view', $userSpreadsheet); // optional policy
        $opts = $sheets->getStatusDropdownOptions(
            $userSpreadsheet->spreadsheet_id,
            $title,
            $userSpreadsheet->status_col
        );
        return response()->json(['data'=>$opts]);
    }
}
