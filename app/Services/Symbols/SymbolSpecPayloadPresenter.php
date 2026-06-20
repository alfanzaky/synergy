<?php

namespace App\Services\Symbols;

use App\Enums\SymbolSpecHealthStatus;
use App\Models\SymbolSpec;

class SymbolSpecPayloadPresenter
{
    public function payload(?SymbolSpec $spec): ?array
    {
        if (! $spec) {
            return null;
        }

        return [
            'id' => $spec->id,
            'source' => $spec->source,
            'broker_server' => $spec->broker_server,
            'symbol_original' => $spec->symbol_original,
            'symbol_key' => $spec->symbol_key,
            'canonical_symbol' => $spec->canonical_symbol,
            'contract_size' => $this->decimalValue($spec->contract_size),
            'tick_size' => $this->decimalValue($spec->tick_size),
            'tick_value' => $this->decimalValue($spec->tick_value),
            'point' => $this->decimalValue($spec->point),
            'digits' => $spec->digits,
            'volume_min' => $this->decimalValue($spec->volume_min),
            'volume_max' => $this->decimalValue($spec->volume_max),
            'volume_step' => $this->decimalValue($spec->volume_step),
            'profit_currency' => $spec->profit_currency,
            'margin_currency' => $spec->margin_currency,
            'base_currency' => $spec->base_currency,
            'quote_currency' => $spec->quote_currency,
            'trade_calc_mode' => $spec->trade_calc_mode,
            'raw_payload' => $spec->raw_payload,
            'last_synced_at' => $spec->last_synced_at?->toISOString(),
        ];
    }

    public function status(?SymbolSpec $spec): SymbolSpecHealthStatus
    {
        if (! $spec) {
            return SymbolSpecHealthStatus::MISSING;
        }

        if (! $spec->last_synced_at || $spec->last_synced_at->lt(now()->subDays(30))) {
            return SymbolSpecHealthStatus::STALE;
        }

        return SymbolSpecHealthStatus::SYNCED;
    }

    public function statusLabel(?SymbolSpec $spec): string
    {
        return $this->status($spec)->label();
    }

    public function tone(?SymbolSpec $spec): string
    {
        return $this->status($spec)->tone();
    }

    private function decimalValue(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
