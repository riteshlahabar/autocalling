<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallStatus extends Model
{
    protected $fillable = [
        'name',
        'label',
        'icon',
        'color',
        'order',
        'is_active',
        'is_selectable',
        'is_connected',
        'is_lead',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_selectable' => 'boolean',
        'order' => 'integer',
        'is_connected' => 'boolean',
        'is_lead' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSelectable($query)
    {
        return $query->where('is_active', true)
                     ->where('is_selectable', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order');
    }
}
