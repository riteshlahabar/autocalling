<?php

namespace App\Services;

use App\Models\SheetCallSchedule;
use App\Models\UserSpreadsheet;
use Illuminate\Support\Carbon;

class SheetDialerService
{
   // app/Services/SheetDialerService.php
public function dueRetriesFirst(int $callerId): ?array
{
    $due = RawData::where('caller_id', $callerId)
        ->dueAttempts()
        ->first();

    return $due ? [
        'raw_data_id' => $due->id,
        'name' => $due->name,
        'number' => $due->number,
    ] : null;
}

public function computeNextBlank(int $callerId): ?array
{
    $pending = RawData::where('caller_id', $callerId)
        ->pending()
        ->whereNull('next_attempt_at')
        ->first();

    return $pending ? [
        'raw_data_id' => $pending->id,
        'name' => $pending->name,
        'number' => $pending->number,
    ] : null;
}

public function scheduleRetry(int $rawDataId, string $status): void
{
    $record = RawData::findOrFail($rawDataId);
    $record->increment('attempts');
    
    if (in_array($status, ['No Answer', 'Busy', 'Call Back'])) {
        $attempt = $record->fresh()->attempts;
        $delay = match($attempt) {
            1 => 2,  // 2 hours
            2 => 4,  // 4 hours
            3 => 24, // 1 day
            default => null
        };
        
        if ($delay) {
            $record->update([
                'status' => $status,
                'next_attempt_at' => now()->addHours($delay),
            ]);
            return;
        }
    }
    
    // Final status or max attempts
    $record->update([
        'status' => $status,
        'next_attempt_at' => null,
    ]);
}

}
