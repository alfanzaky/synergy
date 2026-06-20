<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WatchlistItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'watchlist_id',
        'symbol_id',
        'is_pinned',
        'notes',
    ];

    /**
     * Relasi ke master data simbol
     */
    public function symbol()
    {
        return $this->belongsTo(Symbol::class);
    }

    /**
     * Relasi ke parent watchlist
     */
    public function watchlist()
    {
        return $this->belongsTo(Watchlist::class);
    }
}
