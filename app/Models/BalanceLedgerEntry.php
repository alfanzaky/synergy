<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BalanceLedgerEntry extends Model
{
    protected $fillable = [
        'user_id',
        'portfolio_id',
        'trade_id',
        'delta',
        'balance_before',
        'balance_after',
        'source',
        'note',
        'warning',
        'occurred_at',
    ];

    protected $casts = [
        'delta' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'occurred_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    public function trade(): BelongsTo
    {
        return $this->belongsTo(Trade::class);
    }
}
