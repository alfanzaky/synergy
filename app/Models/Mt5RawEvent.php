<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mt5RawEvent extends Model
{
    protected $fillable = [
        'portfolio_id',
        'broker_sequence',
        'event_type',
        'payload',
        'broker_timestamp_ms',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'broker_timestamp_ms' => 'integer',
        'processed_at' => 'datetime',
    ];
}
