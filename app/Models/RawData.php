<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class RawData extends Model
{
    protected $table = 'raw_data';

    protected $fillable = [
        'caller_id',
        'spreadsheet_id',
        'tab_title',
        'name',
        'address',
        'number',
        'status',
        'notes',
        'attempts',
        'next_attempt_at',
        'last_called_at',
        'last_duration_sec',
    ];

    protected $guarded = [];
    
    protected $casts = [
        'next_attempt_at' => 'datetime',
        'last_called_at' => 'datetime',
        'attempts' => 'integer',
        'last_duration_sec' => 'integer',
    ];

    // ✅ FIXED SCOPE (with 'pending' status)
    public function scopePending(Builder $query): Builder
    {
        return $query->where(function($q) {
            $q->whereNull('status')
              ->orWhere('status', 'pending');
        });
    }

    public function scopeDueAttempts(Builder $query): Builder
    {
        return $query->whereNotNull('next_attempt_at')
                    ->where('next_attempt_at', '<=', now());
    }

    public function scopeCalled(Builder $query): Builder
    {
        return $query->whereNotNull('status')
                    ->where('status', '!=', '')
                    ->where('status', '!=', 'pending');
    }

    // Relationships
    public function caller()
    {
        return $this->belongsTo(Caller::class, 'caller_id');
    }
    
    public function callStatusAudits()
{
    return $this->hasMany(CallStatusAudit::class);
}
}
