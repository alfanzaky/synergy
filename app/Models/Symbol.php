<?php

namespace App\Models;

use Database\Factories\SymbolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Symbol extends Model
{
    /** @use HasFactory<SymbolFactory> */
    use HasFactory;

    protected $fillable = [
        'symbol',
        'api_ticker',
        'name',
        'type',
        'source',
        'source_logo',
        'price',
        'change_24h',
        'last_synced_at',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:8',
        'change_24h' => 'decimal:2',
        'last_synced_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke item watchlist yang menggunakan simbol ini
     */
    public function watchlistItems()
    {
        return $this->hasMany(WatchlistItem::class);
    }
}
