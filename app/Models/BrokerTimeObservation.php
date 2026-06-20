<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BrokerTimeObservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'portfolio_id',
        'observed_at_utc',
        'source',
        'event_type',
        'broker_server',
        'server_time_raw',
        'gmt_time_raw',
        'server_offset_minutes',
        'broker_timestamp_ms',
        'raw_payload',
    ];

    protected $casts = [
        'observed_at_utc' => 'datetime',
        'server_offset_minutes' => 'integer',
        'broker_timestamp_ms' => 'integer',
        'raw_payload' => 'array',
    ];

    public function portfolio()
    {
        return $this->belongsTo(Portfolio::class);
    }
}
