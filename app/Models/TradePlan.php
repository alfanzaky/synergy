<?php

namespace App\Models;

use App\Enums\TradePlanBias;
use App\Enums\TradePlanStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TradePlan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        // Core
        'user_id',
        'portfolio_id',
        'trade_id',
        'symbol',

        // Legacy bias (kept for compat)
        'bias',

        // Guided planner fields
        'market_bias',
        'bias_reasons',

        // Timeframe analysis
        'timeframe',
        'setup_type',
        'htf_type',
        'htf_note',
        'ltf_type',
        'ltf_note',

        // Price levels (execution)
        'entry_price',
        'stop_loss',
        'take_profit',
        'lot_size',
        'risk_amount',
        'rr_ratio',

        // Key levels (analysis)
        'support_level',
        'resistance_level',
        'supply_zone',
        'demand_zone',
        'liquidity_zone',
        'key_levels_note',

        // Entry trigger
        'entry_trigger',
        'entry_trigger_json',

        // Thesis & invalidation
        'notes',
        'invalidation_rule',
        'invalidation_reason',

        // Risk
        'risk_percent',

        // Psychology
        'confidence',
        'emotion_reason',

        // Scores
        'score',
        'planning_score',

        // Status
        'status',

        // Lifecycle timestamps
        'planned_at',
        'executed_at',
        'cancelled_at',
        'watch_until',
        'invalidated_at',
        'expired_at',
    ];

    protected $casts = [
        'status'             => TradePlanStatus::class,
        'bias'               => TradePlanBias::class,
        'market_bias'        => TradePlanBias::class,
        'bias_reasons'       => 'array',
        'entry_trigger_json' => 'array',
        'entry_price'        => 'decimal:8',
        'stop_loss'          => 'decimal:8',
        'take_profit'        => 'decimal:8',
        'support_level'      => 'decimal:8',
        'resistance_level'   => 'decimal:8',
        'supply_zone'        => 'decimal:8',
        'demand_zone'        => 'decimal:8',
        'liquidity_zone'     => 'decimal:8',
        'risk_percent'       => 'decimal:2',
        'risk_amount'        => 'decimal:2',
        'lot_size'           => 'decimal:8',
        'rr_ratio'           => 'decimal:2',
        'score'              => 'integer',
        'planning_score'     => 'integer',
        'confidence'         => 'integer',
        'planned_at'         => 'datetime',
        'executed_at'        => 'datetime',
        'cancelled_at'       => 'datetime',
        'watch_until'        => 'datetime',
        'invalidated_at'     => 'datetime',
        'expired_at'         => 'datetime',
    ];

    protected $appends = [
        'is_mutable',
        'is_cancellable',
        'is_executable',
    ];

    public function getIsMutableAttribute(): bool
    {
        return $this->isMutable();
    }

    public function getIsCancellableAttribute(): bool
    {
        return $this->isCancellable();
    }

    public function getIsExecutableAttribute(): bool
    {
        return $this->isExecutable();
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

    public function trade(): BelongsTo
    {
        return $this->belongsTo(Trade::class);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Whether the plan can still be mutated.
     */
    public function isMutable(): bool
    {
        return in_array($this->status, [
            TradePlanStatus::DRAFT,
            TradePlanStatus::PLANNED,
            TradePlanStatus::WATCHING,
            TradePlanStatus::WAITING,
            TradePlanStatus::READY,
        ], true);
    }

    /**
     * Whether the plan can be cancelled.
     */
    public function isCancellable(): bool
    {
        return in_array($this->status, [
            TradePlanStatus::DRAFT,
            TradePlanStatus::PLANNED,
            TradePlanStatus::WATCHING,
            TradePlanStatus::WAITING,
            TradePlanStatus::READY,
        ], true);
    }

    /**
     * Whether the plan can be executed.
     */
    public function isExecutable(): bool
    {
        return in_array($this->status, [
            TradePlanStatus::PLANNED,
            TradePlanStatus::WAITING,
            TradePlanStatus::READY,
        ], true);
    }

    /**
     * Effective bias — prefers guided market_bias over legacy bias field.
     */
    public function getEffectiveBiasAttribute(): ?TradePlanBias
    {
        return $this->market_bias ?? $this->bias;
    }

    /**
     * Effective invalidation text — prefers new invalidation_rule over legacy field.
     */
    public function getEffectiveInvalidationAttribute(): ?string
    {
        return $this->invalidation_rule ?? $this->invalidation_reason;
    }

    /**
     * Effective planning score — prefers new planning_score over legacy score.
     */
    public function getEffectivePlanningScoreAttribute(): int
    {
        return $this->planning_score ?? $this->score ?? 0;
    }
}
