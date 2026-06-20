<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'trade_id',
        'entry_date',
        'title',
        'content',
        'screenshot_path',
        'type',
        'setup_type',
        'session',
        'market_condition',
        'market_bias',
        'trading_plan',
        'emotion',
        'mistake_tags',
        'discipline_score',
        'followed_plan',
        'respected_risk',
        'overtraded',
        'revenge_traded',
        'net_pnl',
        'total_trades',
        'lesson',
        'tomorrow_focus',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'mistake_tags' => 'array',
        'followed_plan' => 'boolean',
        'respected_risk' => 'boolean',
        'overtraded' => 'boolean',
        'revenge_traded' => 'boolean',
        'discipline_score' => 'integer',
        'net_pnl' => 'decimal:2',
        'total_trades' => 'integer',
    ];

    public function isTradeReview(): bool
    {
        return ($this->type ?? 'trade_review') === 'trade_review';
    }

    public function isDailyNote(): bool
    {
        return $this->type === 'daily_note';
    }

    public function isFreeNote(): bool
    {
        return $this->type === 'free_note';
    }

    /**
     * Get the user that owns the journal entry.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the trade that owns the journal entry.
     */
    public function trade()
    {
        return $this->belongsTo(Trade::class);
    }
}
