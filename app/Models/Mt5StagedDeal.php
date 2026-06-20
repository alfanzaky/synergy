<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mt5StagedDeal extends Model
{
    protected $fillable = [
        'portfolio_id',
        'mt5_sync_session_id',
        'account_login',
        'server',
        'position_id',
        'deal_ticket',
        'entry',
        'deal_time',
        'payload',
    ];

    protected $casts = [
        'deal_time' => 'datetime',
        'payload' => 'array',
    ];

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    public function syncSession(): BelongsTo
    {
        return $this->belongsTo(Mt5SyncSession::class, 'mt5_sync_session_id');
    }
}
