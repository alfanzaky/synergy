<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mt5SyncSession extends Model
{
    protected $fillable = [
        'portfolio_id',
        'external_session_id',
        'account_login',
        'server',
        'mode',
        'status',
        'started_at',
        'completed_at',
        'last_batch_number',
        'total_batches',
        'last_error',
        'metadata',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'last_batch_number' => 'integer',
        'total_batches' => 'integer',
        'metadata' => 'array',
    ];

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }
}
