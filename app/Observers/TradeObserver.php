<?php

namespace App\Observers;

use App\Enums\TradeType;
use App\Events\TradeUpdated;
use App\Models\Trade;

class TradeObserver
{
    /**
     * Handle the Trade "creating" event.
     */
    public function creating(Trade $trade): void
    {
        $this->calculateProfitLoss($trade);
    }

    /**
     * Handle the Trade "updating" event.
     */
    public function updating(Trade $trade): void
    {
        $this->calculateProfitLoss($trade);
    }

    /**
     * Handle the Trade "created" event.
     *
     * Side effects (cache flush & balance recalculation) di-dispatch ke queue
     * agar tidak memperlambat HTTP request. Queue worker akan menanganinya
     * secara asinkron via RecalculatePortfolioBalance listener.
     */
    public function created(Trade $trade): void
    {
        TradeUpdated::dispatch($trade, 'created');
    }

    /**
     * Handle the Trade "updated" event.
     */
    public function updated(Trade $trade): void
    {
        TradeUpdated::dispatch($trade, 'updated');
    }

    /**
     * Handle the Trade "deleted" event.
     */
    public function deleted(Trade $trade): void
    {
        TradeUpdated::dispatch($trade, 'deleted');
    }

    /**
     * Calculate profit/loss automatically based on volume, entry_price, and exit_price.
     */
    protected function calculateProfitLoss(Trade $trade): void
    {
        // Broker Sync Override: If this trade comes from MT5/Broker (has external_id),
        // we completely trust the profit_loss value sent by the broker and do not recalculate.
        if (! empty($trade->external_id)) {
            return;
        }

        // Automatic PnL Engine already calculated and audited this trade.
        if (
            $trade->calculated_profit_loss !== null
            || $trade->pnl_calculation_method !== null
            || $trade->symbol_spec_id !== null
            || $trade->pnl_overridden
        ) {
            return;
        }

        // Only calculate if exit_price is set (trade is being closed)
        if ($trade->exit_price === null) {
            $trade->setAttribute('profit_loss', null);

            return;
        }

        // Skip if profit_loss is already set manually and not dirty
        if ($trade->isDirty('profit_loss') && ! $trade->isDirty('exit_price')) {
            return;
        }

        $volume = (float) ($trade->volume ?? 0.00);
        $entryPrice = (float) ($trade->entry_price ?? 0.00);
        $exitPrice = (float) ($trade->exit_price ?? 0.00);

        if ($volume <= 0 || $entryPrice <= 0 || $exitPrice <= 0) {
            $trade->setAttribute('profit_loss', 0.00);

            return;
        }

        // Calculate based on trade type
        if ($trade->type === TradeType::SELL->value) {
            // For SELL: profit = (entry_price - exit_price) * volume
            $trade->setAttribute('profit_loss', ($entryPrice - $exitPrice) * $volume);
        } else {
            // For BUY: profit = (exit_price - entry_price) * volume
            $trade->setAttribute('profit_loss', ($exitPrice - $entryPrice) * $volume);
        }
    }
}
