<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrokerTransaction extends Model
{
    protected $fillable = [
        'portfolio_id',
        'external_id',
        'type',
        'amount',
        'comment',
        'transacted_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transacted_at' => 'datetime',
    ];

    public function portfolio()
    {
        return $this->belongsTo(Portfolio::class);
    }
}
