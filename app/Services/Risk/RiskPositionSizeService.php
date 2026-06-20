<?php

namespace App\Services\Risk;

use App\Enums\RiskStatus;
use App\Models\Portfolio;
use App\Models\RiskProfile;
use App\Models\SymbolSpec;
use App\Models\User;

class RiskPositionSizeService
{
    /**
     * Calculate position size based on user's risk profile and symbol spec.
     *
     * Uses bcmath for precision (same approach as PnlCalculatorService).
     * Resolves symbol spec using the existing 5-level cascade in SymbolSpec::resolveForTrade().
     *
     * @param  array{symbol: string, direction: string, entry_price: float, stop_loss: ?float, take_profit: ?float, risk_mode: string, risk_value: float}  $input
     */
    public function calculate(User $user, Portfolio $portfolio, array $input): RiskCalculationResult
    {
        $symbol     = strtoupper($input['symbol']);
        $brokerSymbolInput = $input['broker_symbol'] ?? null;
        $direction  = $input['direction'];
        $entryPrice = (float) $input['entry_price'];
        $stopLoss   = isset($input['stop_loss']) ? (float) $input['stop_loss'] : null;
        $takeProfit = isset($input['take_profit']) ? (float) $input['take_profit'] : null;
        $riskMode   = $input['risk_mode'];
        $riskValue  = (float) $input['risk_value'];

        $warnings = [];

        // 1. Load active risk profile for this portfolio (or use sensible defaults)
        $profile = app(\App\Services\Risk\RiskProfileResolver::class)->resolveActiveProfile($user, $portfolio);

        $requireStopLoss    = $profile->require_stop_loss ?? true;
        $minRiskRewardRatio = (float) ($profile->min_risk_reward_ratio ?? 2.00);
        $riskPerTradeLimit  = (float) ($profile->risk_per_trade_percent ?? 1.00);

        // Guard: Stop loss required
        if ($stopLoss === null && $requireStopLoss) {
            $warnings[] = 'Stop loss is required by your risk profile but was not provided.';
            return $this->buildIncompleteResult(
                $symbol, $brokerSymbolInput, $direction, $entryPrice,
                $stopLoss, $takeProfit, $riskMode, $riskValue,
                $warnings, null
            );
        }

        // Guard: Zero stop distance
        if ($stopLoss !== null && $stopLoss == $entryPrice) {
            $warnings[] = 'Stop loss cannot be equal to entry price.';
            return $this->buildIncompleteResult(
                $symbol, $brokerSymbolInput, $direction, $entryPrice,
                $stopLoss, $takeProfit, $riskMode, $riskValue,
                $warnings, null
            );
        }

        // Guard: Direction-aware validation
        if ($stopLoss !== null) {
            if (strtoupper($direction) === 'BUY' && $stopLoss > $entryPrice) {
                $warnings[] = 'For a BUY position, stop loss must be below entry price.';
                return $this->buildIncompleteResult(
                    $symbol, $brokerSymbolInput, $direction, $entryPrice,
                    $stopLoss, $takeProfit, $riskMode, $riskValue,
                    $warnings, null
                );
            }
            if (strtoupper($direction) === 'SELL' && $stopLoss < $entryPrice) {
                $warnings[] = 'For a SELL position, stop loss must be above entry price.';
                return $this->buildIncompleteResult(
                    $symbol, $brokerSymbolInput, $direction, $entryPrice,
                    $stopLoss, $takeProfit, $riskMode, $riskValue,
                    $warnings, null
                );
            }
        }

        if ($takeProfit !== null) {
            if ($takeProfit == $entryPrice) {
                $warnings[] = 'Take profit cannot be equal to entry price.';
                return $this->buildIncompleteResult(
                    $symbol, $brokerSymbolInput, $direction, $entryPrice,
                    $stopLoss, $takeProfit, $riskMode, $riskValue,
                    $warnings, null
                );
            }
            if (strtoupper($direction) === 'BUY' && $takeProfit < $entryPrice) {
                $warnings[] = 'For a BUY position, take profit must be above entry price.';
                return $this->buildIncompleteResult(
                    $symbol, $brokerSymbolInput, $direction, $entryPrice,
                    $stopLoss, $takeProfit, $riskMode, $riskValue,
                    $warnings, null, RiskStatus::BLOCKED
                );
            }
            if (strtoupper($direction) === 'SELL' && $takeProfit > $entryPrice) {
                $warnings[] = 'For a SELL position, take profit must be below entry price.';
                return $this->buildIncompleteResult(
                    $symbol, $brokerSymbolInput, $direction, $entryPrice,
                    $stopLoss, $takeProfit, $riskMode, $riskValue,
                    $warnings, null, RiskStatus::BLOCKED
                );
            }
        }

        // 2. Resolve symbol spec via SymbolSpec cascade
        $canonicalSymbol = SymbolSpec::canonicalize($symbol);
        $spec = SymbolSpec::resolveForTrade($portfolio->id, strtolower($symbol), $canonicalSymbol, $brokerSymbolInput);

        $brokerSymbol       = $spec?->symbol_original ?? $brokerSymbolInput;
        $symbolSpecSnapshot = $spec ? $this->snapshotSpec($spec) : null;

        // Guard: No symbol spec
        if ($spec === null) {
            $warnings[] = 'No symbol spec found. Calculation is estimated and volume cannot be calculated.';
            return $this->buildIncompleteResult(
                $symbol, $brokerSymbol, $direction, $entryPrice,
                $stopLoss, $takeProfit, $riskMode, $riskValue,
                $warnings, $symbolSpecSnapshot, RiskStatus::CAUTION
            );
        }

        // 6. Calculate risk amount from balance
        $balance = (float) $portfolio->balance;

        if ($riskMode === 'percent') {
            $riskAmount = round($balance * ($riskValue / 100), 2);
        } else {
            $riskAmount = round($riskValue, 2);
        }

        $tickSize  = (float) $spec->tick_size;
        $tickValue = (float) $spec->tick_value;
        $contractSize = (float) $spec->contract_size;

        $stopDistance = null;
        $recommendedVolume = null;
        $normalizedVolume  = null;
        $potentialLoss     = null;
        $potentialProfit   = null;
        $riskRewardRatio   = null;

        if ($stopLoss !== null) {
            $stopDistance = abs($entryPrice - $stopLoss);

            if ($stopDistance > 0) {
                // Guard: invalid spec values for normal calculation
                if ($tickSize <= 0 || $tickValue <= 0) {
                    if ($contractSize > 0) {
                        // Fallback logic
                        $warnings[] = 'Symbol spec incomplete. Calculation is estimated.';
                        $lossPerVolume = $stopDistance * $contractSize;
                        if ($lossPerVolume > 0) {
                            $recommendedVolume = round($riskAmount / $lossPerVolume, 8);
                            $normalizedVolume = $this->normalizeVolume($recommendedVolume, $spec);
                            $potentialLoss = round($normalizedVolume * $lossPerVolume, 2);
                            
                            if ($takeProfit !== null) {
                                $tpDistance = abs($takeProfit - $entryPrice);
                                $potentialProfit = round($normalizedVolume * ($tpDistance * $contractSize), 2);
                            }
                        }
                    } else {
                        $warnings[] = "Symbol spec for {$spec->symbol_original} has invalid tick_size ({$tickSize}) or tick_value ({$tickValue}).";
                        return $this->buildIncompleteResult(
                            $symbol, $brokerSymbol, $direction, $entryPrice,
                            $stopLoss, $takeProfit, $riskMode, $riskValue,
                            $warnings, $symbolSpecSnapshot
                        );
                    }
                } else {
                    // Normal bcmath calculation
                    $stopDistStr = number_format($stopDistance, 8, '.', '');
                    $tickSizeStr = number_format($tickSize, 8, '.', '');
                    $tickValueStr = number_format($tickValue, 8, '.', '');
                    $riskAmountStr = number_format($riskAmount, 2, '.', '');

                    // ticks = stop_distance / tick_size
                    $ticksStr = bcdiv($stopDistStr, $tickSizeStr, 10);

                    // loss_per_lot = ticks * tick_value
                    $lossPerLotStr = bcmul($ticksStr, $tickValueStr, 10);

                    if ((float) $lossPerLotStr > 0) {
                        // volume = risk_amount / loss_per_lot
                        $volumeStr = bcdiv($riskAmountStr, $lossPerLotStr, 10);
                        $recommendedVolume = round((float) $volumeStr, 8);

                        // Normalize volume to step, clamp to min/max
                        $normalizedVolume = $this->normalizeVolume($recommendedVolume, $spec);

                        // Calculate potential loss/profit using normalized volume
                        $potentialLoss = round(
                            (float) bcmul(bcmul($ticksStr, $tickValueStr, 10), number_format($normalizedVolume, 8, '.', ''), 10),
                            2
                        );

                        // Potential profit (if take profit is set)
                        if ($takeProfit !== null) {
                            $tpDistance = abs($takeProfit - $entryPrice);
                            $tpDistStr = number_format($tpDistance, 8, '.', '');
                            $tpTicksStr = bcdiv($tpDistStr, $tickSizeStr, 10);
                            $potentialProfit = round(
                                (float) bcmul(bcmul($tpTicksStr, $tickValueStr, 10), number_format($normalizedVolume, 8, '.', ''), 10),
                                2
                            );
                        }
                    }
                }
            }
        }

        // 11. Risk/Reward ratio
        if ($potentialLoss !== null && $potentialLoss > 0 && $potentialProfit !== null) {
            $riskRewardRatio = round($potentialProfit / $potentialLoss, 2);
        }

        // 12. Generate warnings and determine status
        $status = RiskStatus::SAFE;

        if ($spec === null || ($tickSize <= 0 || $tickValue <= 0)) {
            $status = RiskStatus::CAUTION;
        }

        // RR below threshold
        if ($riskRewardRatio !== null && $riskRewardRatio < $minRiskRewardRatio) {
            $warnings[] = "Risk/reward ratio ({$riskRewardRatio}) is below your minimum threshold ({$minRiskRewardRatio}).";
            $status = RiskStatus::CAUTION;
        }

        // Risk exceeds profile limit
        if ($balance > 0 && $riskAmount > 0) {
            $actualRiskPercent = round(($riskAmount / $balance) * 100, 2);
            if ($actualRiskPercent > $riskPerTradeLimit) {
                $warnings[] = "Risk amount (\${$riskAmount}) is {$actualRiskPercent}% of balance, exceeding your {$riskPerTradeLimit}% per-trade limit.";
                $status = RiskStatus::CAUTION;
            }
        }

        // Volume clamped to min
        if ($recommendedVolume !== null && $normalizedVolume !== null && $normalizedVolume > $recommendedVolume) {
            $warnings[] = 'Recommended volume was below the symbol minimum. Position uses minimum lot size, which increases actual risk.';
            $status = RiskStatus::CAUTION;
        }

        // Volume clamped to max
        if ($recommendedVolume !== null && $normalizedVolume !== null && $recommendedVolume > ($spec->volume_max ?? 100.0)) {
            if ($normalizedVolume < $recommendedVolume) {
                $warnings[] = 'Recommended volume exceeds broker maximum. Volume was clamped to max.';
                $status = RiskStatus::CAUTION;
            }
        }

        $priceSnapshot = [
            'balance'     => $balance,
            'entry_price' => $entryPrice,
            'stop_loss'   => $stopLoss,
            'take_profit' => $takeProfit,
            'captured_at' => now()->toIso8601String(),
        ];

        return new RiskCalculationResult(
            symbol:              $symbol,
            brokerSymbol:        $brokerSymbol,
            direction:           $direction,
            entryPrice:          $entryPrice,
            stopLoss:            $stopLoss,
            takeProfit:          $takeProfit,
            riskMode:            $riskMode,
            riskValue:           $riskValue,
            riskAmount:          $riskAmount,
            stopDistance:        $stopDistance,
            recommendedVolume:   $recommendedVolume,
            normalizedVolume:    $normalizedVolume,
            potentialLoss:       $potentialLoss,
            potentialProfit:     $potentialProfit,
            riskRewardRatio:     $riskRewardRatio,
            status:              $status,
            warnings:            $warnings,
            symbolSpecSnapshot:  $symbolSpecSnapshot,
            priceSnapshot:       $priceSnapshot,
        );
    }

    /**
     * Normalize volume to the symbol's volume_step, clamped between volume_min and volume_max.
     */
    private function normalizeVolume(float $rawVolume, SymbolSpec $spec): float
    {
        $volumeMin  = (float) ($spec->volume_min ?? 0.01);
        $volumeMax  = (float) ($spec->volume_max ?? 100.0);
        $volumeStep = (float) ($spec->volume_step ?? 0.01);

        if ($volumeStep <= 0) {
            $volumeStep = 0.01;
        }

        // Floor to nearest step
        $normalized = floor($rawVolume / $volumeStep) * $volumeStep;

        // Clamp to min/max
        $normalized = max($volumeMin, $normalized);
        $normalized = min($volumeMax, $normalized);

        return round($normalized, 8);
    }

    private function buildIncompleteResult(
        string $symbol,
        ?string $brokerSymbol,
        string $direction,
        float $entryPrice,
        ?float $stopLoss,
        ?float $takeProfit,
        string $riskMode,
        float $riskValue,
        array $warnings,
        ?array $symbolSpecSnapshot,
        RiskStatus $status = RiskStatus::BLOCKED
    ): RiskCalculationResult {
        return new RiskCalculationResult(
            symbol:              $symbol,
            brokerSymbol:        $brokerSymbol,
            direction:           $direction,
            entryPrice:          $entryPrice,
            stopLoss:            $stopLoss,
            takeProfit:          $takeProfit,
            riskMode:            $riskMode,
            riskValue:           $riskValue,
            riskAmount:          null,
            stopDistance:        null,
            recommendedVolume:   null,
            normalizedVolume:    null,
            potentialLoss:       null,
            potentialProfit:     null,
            riskRewardRatio:     null,
            status:              $status,
            warnings:            $warnings,
            symbolSpecSnapshot:  $symbolSpecSnapshot,
            priceSnapshot:       null,
        );
    }

    /**
     * Create a snapshot of the symbol spec for audit trail.
     */
    private function snapshotSpec(SymbolSpec $spec): array
    {
        return [
            'id'              => $spec->id,
            'symbol_original' => $spec->symbol_original,
            'symbol_key'      => $spec->symbol_key,
            'canonical_symbol' => $spec->canonical_symbol,
            'contract_size'   => (float) $spec->contract_size,
            'tick_size'       => (float) $spec->tick_size,
            'tick_value'      => (float) $spec->tick_value,
            'volume_min'      => (float) ($spec->volume_min ?? 0.01),
            'volume_max'      => (float) ($spec->volume_max ?? 100.0),
            'volume_step'     => (float) ($spec->volume_step ?? 0.01),
            'point'           => $spec->point ? (float) $spec->point : null,
            'digits'          => $spec->digits,
            'source'          => $spec->source,
            'confidence'      => $spec->confidenceLabel(),
        ];
    }
}
