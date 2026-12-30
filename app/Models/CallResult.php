<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallResult extends Model
{
    protected $fillable = [
        'caller_id',
        'service_day',
        'dialed_calls',
        'connected_calls',
        'leads',
        'closures',
        'total_call_time',
        'avg_duration',
        'status',
    ];

    protected $casts = [
        'service_day' => 'date',
        'dialed_calls' => 'integer',
        'connected_calls' => 'integer',
        'leads' => 'integer',
        'closures' => 'integer',
        'total_call_time' => 'integer',
        'avg_duration' => 'decimal:2',
    ];

    public function caller()
    {
        return $this->belongsTo(Caller::class, 'caller_id');
    }
}
