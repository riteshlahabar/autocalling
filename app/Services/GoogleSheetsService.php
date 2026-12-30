<?php

namespace App\Services;

use Google_Client;
use Google_Service_Sheets;
use Google_Service_Sheets_BatchGetValuesResponse;
use Google_Service_Sheets_ValueRange;

class GoogleSheetsService
{
    protected Google_Service_Sheets $svc;

    /**
     * Build an authenticated Sheets client with WRITE scope.
     * Expects GOOGLE_SA_CREDENTIALS (absolute or base_path-relative) to point to a service account JSON. 
     */
    public function __construct(string $credentialsPath = null)
    {
        $client = new Google_Client();
        $client->setApplicationName('Dialer Sheets');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
        
        // ✅ FIXED - Proper validation
        $credPath = $credentialsPath ?: base_path(env('GOOGLE_SA_CREDENTIALS', 'storage/app/google/credentials.json'));

        if (!file_exists($credPath)) {
            throw new \Exception("Google credentials file not found: {$credPath}");
        }

        if (is_dir($credPath)) {
            throw new \Exception("Google credentials path is a directory, not a file: {$credPath}");
        }

        $client->setAuthConfig($credPath);
        $client->setAccessType('offline');

        $this->svc = new Google_Service_Sheets($client);
    }

    /**
     * List tab titles in a spreadsheet.
     */
    public function listTabs(string $spreadsheetId): array
    {
        $resp = $this->svc->spreadsheets->get($spreadsheetId);
        $tabs = [];
        foreach ($resp->getSheets() as $s) {
            $tabs[] = $s->getProperties()->getTitle();
        }
        return $tabs;
    }

    /**
     * Read values for an A1 range (e.g., "'Sheet1'!A1:C100").
     * Returns a 2D array of values (rows). 
     */
    public function readRange(string $spreadsheetId, string $a1Range): array
    {
        $resp = $this->svc->spreadsheets_values->get($spreadsheetId, $a1Range);
        return $resp->getValues() ?? [];
    }

    /**
     * Write values to an A1 range using spreadsheets.values.update.
     * Values must be a 2D array; USER_ENTERED mimics manual edits and respects formatting/validation. 
     */
    public function writeRange(
        string $spreadsheetId,
        string $a1Range,
        array $values,
        string $valueInputOption = 'USER_ENTERED'
    ): void {
        $body = new Google_Service_Sheets_ValueRange([
            'values' => $values,
            'majorDimension' => 'ROWS',
        ]);
        $params = ['valueInputOption' => $valueInputOption];
        $this->svc->spreadsheets_values->update($spreadsheetId, $a1Range, $body, $params);
    }

    /**
     * Batch read multiple ranges in one call.
     */
    public function batchRead(string $spreadsheetId, array $ranges): Google_Service_Sheets_BatchGetValuesResponse
    {
        return $this->svc->spreadsheets_values->batchGet($spreadsheetId, ['ranges' => $ranges]);
    }

    /**
     * Update a single row range like "'Sheet1'!C10:E10" with RAW or USER_ENTERED.
     * Returns updated cell count. 
     */
    public function updateRange(string $spreadsheetId, string $range, array $rowValues, string $inputOption = 'RAW'): int
    {
        $body = new Google_Service_Sheets_ValueRange([
            'range'  => $range,
            'values' => $rowValues,
            'majorDimension' => 'ROWS',
        ]);
        $res = $this->svc->spreadsheets_values->update($spreadsheetId, $range, $body, ['valueInputOption' => $inputOption]);
        return (int) ($res->getUpdatedCells() ?? 0);
    }

    /**
     * Read data validation items for a specific column by fetching grid data.
     * Pass tab title already quoted if it contains spaces (e.g., "'My Sheet'") or plain otherwise.
     * statusColLetter is the A1 column letter (e.g., "D").
     */
    public function getStatusDropdownOptions(string $spreadsheetId, string $tabTitle, string $statusColLetter): array
    {
        $fields = 'sheets(properties(title),data(rowData(values(userEnteredValue,dataValidation))))';
        $resp = $this->svc->spreadsheets->get($spreadsheetId, [
            'ranges' => "{$tabTitle}!{$statusColLetter}:{$statusColLetter}",
            'includeGridData' => true,
            'fields' => $fields,
        ]);

        $opts = [];
        foreach ($resp->getSheets() as $sheet) {
            foreach ((array) $sheet->getData() as $grid) {
                foreach ((array) $grid->getRowData() as $row) {
                    foreach ((array) $row->getValues() as $cell) {
                        $dv = $cell->getDataValidation();
                        if ($dv && $dv->getCondition() && $dv->getCondition()->getValues()) {
                            foreach ($dv->getCondition()->getValues() as $v) {
                                $userEntered = $v->getUserEnteredValue();
                                if ($userEntered !== null && $userEntered !== '') {
                                    $opts[] = $userEntered;
                                }
                            }
                        }
                    }
                }
            }
        }
        
        // Deduplicate while preserving order
        $seen = [];
        $out = [];
        foreach ($opts as $o) {
            if (!isset($seen[$o])) {
                $seen[$o] = true;
                $out[] = $o;
            }
        }
        return $out;
    }
}
