<?php

namespace App\Services\Risk;

use App\Enums\RiskStatus;

class RiskCalculationResult
{
    public function __construct(
        public readonly string $symbol,
        public readonly ?string $brokerSymbol,
        public readonly string $direction,
        public readonly float $entryPrice,
        public readonly ?float $stopLoss,
        public readonly ?float $takeProfit,
        public readonly string $riskMode,
        public readonly float $riskValue,
        public readonly ?float $riskAmount,
        public readonly ?float $stopDistance,
        public readonly ?float $recommendedVolume,
        public readonly ?float $normalizedVolume,
        public readonly ?float $potentialLoss,
        public readonly ?float $potentialProfit,
        public readonly ?float $riskRewardRatio,
        public readonly RiskStatus $status,
        public readonly array $warnings,
        public readonly ?array $symbolSpecSnapshot,
        public readonly ?array $priceSnapshot,
    ) {}

    /**
     * Convert to array for persistence or JSON response.
     */
    public function toArray(): array
    {
        return [
            'symbol'               => $this->symbol,
            'broker_symbol'        => $this->brokerSymbol,
            'direction'            => $this->direction,
            'entry_price'          => $this->entryPrice,
            'stop_loss'            => $this->stopLoss,
            'take_profit'          => $this->takeProfit,
            'risk_mode'            => $this->riskMode,
            'risk_value'           => $this->riskValue,
            'risk_amount'          => $this->riskAmount,
            'stop_distance'        => $this->stopDistance,
            'recommended_volume'   => $this->recommendedVolume,
            'normalized_volume'    => $this->normalizedVolume,
            'potential_loss'       => $this->potentialLoss,
            'potential_profit'     => $this->potentialProfit,
            'risk_reward_ratio'    => $this->riskRewardRatio,
            'status'               => $this->status->value,
            'warnings'             => $this->warnings,
            'symbol_spec_snapshot' => $this->symbolSpecSnapshot,
            'price_snapshot'       => $this->priceSnapshot,
        ];
    }
}
