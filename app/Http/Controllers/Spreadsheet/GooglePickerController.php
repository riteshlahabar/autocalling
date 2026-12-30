<?php

namespace App\Http\Controllers\Spreadsheet;
use App\Http\Controllers\Controller;
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Google\Service\Exception as GoogleServiceException;

class GooglePickerController extends Controller
{
    public function listSpreadsheets()
{
    $drive = new \App\Services\GoogleDriveService();
    $files = $drive->listSpreadsheets(50);
    return response()->json($files['files'] ?? []);
}

public function listTabs($spreadsheetId)
{
    $sheets = new \App\Services\GoogleSheetsService();
    $tabs = $sheets->listTabs($spreadsheetId);
    return response()->json(['tabs' => $tabs]);
}
}
