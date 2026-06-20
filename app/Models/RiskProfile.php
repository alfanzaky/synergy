<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'portfolio_id',
        'name',
        'risk_per_trade_percent',
        'max_daily_loss_percent',
        'max_weekly_loss_percent',
        'max_open_risk_percent',
        'max_trades_per_day',
        'min_risk_reward_ratio',
        'require_stop_loss',
        'cooldown_after_losses',
        'is_active',
    ];

    protected $casts = [
        'risk_per_trade_percent'  => 'decimal:2',
        'max_daily_loss_percent'  => 'decimal:2',
        'max_weekly_loss_percent' => 'decimal:2',
        'max_open_risk_percent'   => 'decimal:2',
        'max_trades_per_day'      => 'integer',
        'min_risk_reward_ratio'   => 'decimal:2',
        'require_stop_loss'       => 'boolean',
        'cooldown_after_losses'   => 'integer',
        'is_active'               => 'boolean',
    ];

    // ─────────────────────────────────────────────────────────────────────────
    // Boot
    // ─────────────────────────────────────────────────────────────────────────

    protected static function boot()
    {
        parent::boot();

        static::saved(function ($profile) {
            if ($profile->is_active) {
                // Deactivate all other profiles for this user and portfolio
                static::where('user_id', $profile->user_id)
                    ->where('portfolio_id', $profile->portfolio_id)
                    ->where('id', '!=', $profile->id)
                    ->update(['is_active' => false]);
            }
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Scopes
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Scope to only active profiles.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to a specific portfolio.
     */
    public function scopeForPortfolio($query, int $portfolioId)
    {
        return $query->where('portfolio_id', $portfolioId);
    }
}
