<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PendingOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'portfolio_id',
        'ticket',
        'symbol',
        'type',
        'volume',
        'price_order',
        'price_current',
        'sl',
        'tp',
        'placed_at',
    ];

    protected $casts = [
        'volume' => 'decimal:8',
        'price_order' => 'decimal:8',
        'price_current' => 'decimal:8',
        'sl' => 'decimal:8',
        'tp' => 'decimal:8',
        'placed_at' => 'datetime',
    ];

    /**
     * Get the user that owns the order.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the portfolio that owns the order.
     */
    public function portfolio()
    {
        return $this->belongsTo(Portfolio::class);
    }
}
