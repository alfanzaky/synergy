<?php

namespace App\Models;

use App\Enums\RiskDirection;
use App\Enums\RiskMode;
use App\Enums\RiskStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskCalculation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'portfolio_id',
        'symbol',
        'broker_symbol',
        'direction',
        'entry_price',
        'stop_loss',
        'take_profit',
        'risk_mode',
        'risk_value',
        'risk_amount',
        'stop_distance',
        'recommended_volume',
        'normalized_volume',
        'potential_loss',
        'potential_profit',
        'risk_reward_ratio',
        'status',
        'warnings',
        'symbol_spec_snapshot',
        'price_snapshot',
    ];

    protected $casts = [
        'direction'            => RiskDirection::class,
        'risk_mode'            => RiskMode::class,
        'status'               => RiskStatus::class,
        'entry_price'          => 'decimal:8',
        'stop_loss'            => 'decimal:8',
        'take_profit'          => 'decimal:8',
        'risk_value'           => 'decimal:2',
        'risk_amount'          => 'decimal:2',
        'stop_distance'        => 'decimal:8',
        'recommended_volume'   => 'decimal:8',
        'normalized_volume'    => 'decimal:8',
        'potential_loss'       => 'decimal:2',
        'potential_profit'     => 'decimal:2',
        'risk_reward_ratio'    => 'decimal:2',
        'warnings'             => 'array',
        'symbol_spec_snapshot' => 'array',
        'price_snapshot'       => 'array',
    ];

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
}
