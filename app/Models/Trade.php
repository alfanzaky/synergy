<?php

namespace App\Models;

use App\Enums\TradeStatus;
use App\Enums\TradeType;
use App\Observers\TradeObserver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trade extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * @deprecated Use TradeStatus::OPEN instead.
     */
    public const STATUS_OPEN = 'open';

    /**
     * @deprecated Use TradeStatus::CLOSED instead.
     */
    public const STATUS_CLOSED = 'closed';

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::observe(TradeObserver::class);
    }

    protected $fillable = [
        'user_id',
        'portfolio_id',
        'external_id',
        'mt5_deal_ticket',
        'symbol',
        'type',
        'volume',
        'entry_price',
        'sl',
        'tp',
        'exit_price',
        'status',
        'profit_loss',
        'swap',
        'commission',
        'gross_profit_loss',
        'calculated_profit_loss',
        'pnl_calculation_method',
        'pnl_overridden',
        'profit_loss_override',
        'pnl_override_reason',
        'symbol_spec_id',
        'pnl_warning',
        'opened_at',
        'closed_at',
        'notes',
    ];

    protected $casts = [
        'status' => TradeStatus::class,
        'volume' => 'decimal:8',
        'entry_price' => 'decimal:8',
        'sl' => 'decimal:8',
        'tp' => 'decimal:8',
        'exit_price' => 'decimal:8',
        'profit_loss' => 'decimal:2',
        'swap' => 'decimal:2',
        'commission' => 'decimal:2',
        'gross_profit_loss' => 'decimal:2',
        'calculated_profit_loss' => 'decimal:2',
        'profit_loss_override' => 'decimal:2',
        'pnl_overridden' => 'boolean',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    /**
     * Get the user that owns the trade.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the portfolio that owns the trade.
     */
    public function portfolio()
    {
        return $this->belongsTo(Portfolio::class);
    }

    /**
     * Get the symbol spec used for this trade.
     */
    public function symbolSpec()
    {
        return $this->belongsTo(SymbolSpec::class);
    }

    /**
     * Get the journal entries for the trade.
     */
    public function journalEntries()
    {
        return $this->hasMany(JournalEntry::class);
    }

    /**
     * Scope a query to only include open trades.
     */
    public function scopeOpen($query)
    {
        return $query->where('status', TradeStatus::OPEN);
    }

    /**
     * Scope a query to only include closed trades.
     */
    public function scopeClosed($query)
    {
        return $query->where('status', TradeStatus::CLOSED);
    }

    /**
     * Scope a query to only include buy trades.
     */
    public function scopeBuy($query)
    {
        return $query->where('type', TradeType::BUY->value);
    }

    /**
     * Scope a query to only include sell trades.
     */
    public function scopeSell($query)
    {
        return $query->where('type', TradeType::SELL->value);
    }

    /**
     * Check if trade is open.
     */
    public function isOpen(): bool
    {
        return $this->status === TradeStatus::OPEN;
    }

    /**
     * Check if trade is closed.
     */
    public function isClosed(): bool
    {
        return $this->status === TradeStatus::CLOSED;
    }

    /**
     * Get the trade plan linked to this trade (if any).
     */
    public function tradePlan()
    {
        return $this->hasOne(TradePlan::class);
    }
}
