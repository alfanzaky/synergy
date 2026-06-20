<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * PortfolioFinancialSnapshot
 *
 * Mewakili 'Immutable Event Log' dari kondisi keuangan portfolio.
 * Hanya mendukung operasi Append-Only.
 */
class PortfolioFinancialSnapshot extends Model
{
    // Snapshot bersifat immutable setelah ditulis
    public $timestamps = false;

    protected $fillable = [
        'portfolio_id',
        'balance',
        'credit',
        'equity',
        'timestamp',
        'source',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'credit' => 'decimal:2',
        'equity' => 'decimal:2',
        'timestamp' => 'integer',
        'created_at' => 'datetime',
    ];

    public function portfolio()
    {
        return $this->belongsTo(Portfolio::class);
    }
}
