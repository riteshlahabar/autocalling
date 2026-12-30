<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Caller;

class CallStatusAudit extends Model
{
    use HasFactory;

    protected $table = 'call_status_audits';

    protected $fillable = [
    'caller_id',
    'raw_data_id',
    'status',
    'notes',
    'duration_sec',
    'ended_at',
];

    protected $casts = [
        'ended_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

   public function caller()
{
    return $this->belongsTo(Caller::class);
}

    public function rawData()
    {
        return $this->belongsTo(RawData::class);
    }
}
