<?php

namespace App\Services\Trading;

use App\Models\SymbolSpec;
use InvalidArgumentException;

class PnlResult
{
    public function __construct(
        public readonly float $grossPnl,
        public readonly float $netPnl,
        public readonly string $calculationMethod,
        public readonly ?int $symbolSpecId,
        public readonly ?string $warning = null
    ) {}
}

class PnlCalculatorService
{
    /**
     * Calculate PnL based on a given symbol spec.
     * Uses bcmath to avoid floating point precision issues during intermediate steps.
     * 
     * Formula:
     * BUY: ((exit_price - entry_price) / tick_size) * tick_value * volume
     * SELL: ((entry_price - exit_price) / tick_size) * tick_value * volume
     * Net = Gross - commission + swap
     *
     * @param string $type 'buy' or 'sell'
     * @param float $entryPrice
     * @param float $exitPrice
     * @param float $volume
     * @param SymbolSpec|null $spec
     * @param float $commission
     * @param float $swap
     * @return PnlResult
     */
    public function calculate(
        string $type,
        float $entryPrice,
        float $exitPrice,
        float $volume,
        ?SymbolSpec $spec,
        float $commission = 0.0,
        float $swap = 0.0
    ): PnlResult {
        if ($spec === null) {
            // Fallback to naive calculation
            $priceDiff = $type === 'buy' ? ($exitPrice - $entryPrice) : ($entryPrice - $exitPrice);
            $grossPnl = $priceDiff * $volume;
            $netPnl = $grossPnl - $commission + $swap;

            return new PnlResult(
                grossPnl: round($grossPnl, 2),
                netPnl: round($netPnl, 2),
                calculationMethod: 'fallback',
                symbolSpecId: null,
                warning: 'Symbol spec unavailable. This is a naive fallback estimate. Sync your MT5 account to get accurate specs.'
            );
        }

        if ((float) $spec->tick_size <= 0 || (float) $spec->tick_value <= 0) {
            throw new InvalidArgumentException("Symbol spec for {$spec->symbol_original} has invalid tick_size or tick_value.");
        }

        // bcmath requires strings
        $entryStr = number_format($entryPrice, 8, '.', '');
        $exitStr = number_format($exitPrice, 8, '.', '');
        $volStr = number_format($volume, 8, '.', '');
        $tickSizeStr = number_format($spec->tick_size, 8, '.', '');
        $tickValueStr = number_format($spec->tick_value, 8, '.', '');

        // 1. Price diff
        if ($type === 'buy') {
            $diffStr = bcsub($exitStr, $entryStr, 10);
        } else {
            $diffStr = bcsub($entryStr, $exitStr, 10);
        }

        // 2. Ticks = diff / tick_size
        $ticksStr = bcdiv($diffStr, $tickSizeStr, 10);

        // 3. Gross PnL = ticks * tick_value * volume
        $step1 = bcmul($ticksStr, $tickValueStr, 10);
        $grossPnlStr = bcmul($step1, $volStr, 10);
        $grossPnl = (float) $grossPnlStr;

        $netPnl = $grossPnl - $commission + $swap;

        return new PnlResult(
            grossPnl: round($grossPnl, 2),
            netPnl: round($netPnl, 2),
            calculationMethod: $spec->confidenceLabel(),
            symbolSpecId: $spec->id
        );
    }
}
