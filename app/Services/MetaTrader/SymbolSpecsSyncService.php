<?php

namespace App\Services\MetaTrader;

use App\Models\Mt5RawEvent;
use App\Models\Mt5SyncSession;
use App\Models\Portfolio;
use App\Models\SymbolSpec;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SymbolSpecsSyncService
{
    public function process(Mt5RawEvent $rawEvent): void
    {
        $portfolio = Portfolio::findOrFail($rawEvent->portfolio_id);
        $data = $rawEvent->payload ?? [];
        $symbols = $this->specsFromPayload($data);

        $session = $this->resolveSession($portfolio, $data);

        DB::transaction(function () use ($portfolio, $symbols, $session, $rawEvent): void {
            foreach ($symbols as $spec) {
                $this->upsertSpec($portfolio, $spec);
            }

            $session->forceFill([
                'status' => 'completed',
                'completed_at' => now(),
                'last_batch_number' => 1,
                'total_batches' => 1,
                'metadata' => array_merge($session->metadata ?? [], [
                    'synced_symbols' => collect($symbols)->pluck('symbol')->filter()->values()->all(),
                ]),
            ])->save();

            if (Schema::hasColumn('portfolios', 'symbol_specs_status')) {
                DB::table('portfolios')->where('id', $portfolio->id)->update([
                    'symbol_specs_status' => 'complete',
                ]);
            }

            $rawEvent->update(['processed_at' => now()]);
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function specsFromPayload(array $data): array
    {
        if (isset($data['symbol_specs']) && is_array($data['symbol_specs'])) {
            return $data['symbol_specs'];
        }

        if (! isset($data['symbols']) || ! is_array($data['symbols'])) {
            return [];
        }

        return collect($data['symbols'])
            ->filter(fn ($symbol): bool => is_array($symbol) && $this->looksLikeSymbolSpec($symbol))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $symbol
     */
    private function looksLikeSymbolSpec(array $symbol): bool
    {
        foreach (['digits', 'point', 'contract_size', 'trade_contract_size', 'tick_size', 'trade_tick_size', 'tick_value', 'trade_tick_value'] as $specField) {
            if (array_key_exists($specField, $symbol)) {
                return true;
            }
        }

        return false;
    }

    private function resolveSession(Portfolio $portfolio, array $data): Mt5SyncSession
    {
        return Mt5SyncSession::create([
            'portfolio_id' => $portfolio->id,
            'external_session_id' => $data['session_id'] ?? null,
            'account_login' => data_get($data, 'account.login') ?? $data['account_login'] ?? null,
            'server' => data_get($data, 'account.server') ?? $data['server'] ?? $portfolio->broker_server,
            'mode' => 'symbol_specs',
            'status' => 'running',
            'started_at' => now(),
            'metadata' => [],
        ]);
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function upsertSpec(Portfolio $portfolio, array $spec): void
    {
        $symbol = strtoupper((string) ($spec['symbol'] ?? $spec['name'] ?? ''));

        if ($symbol === '') {
            return;
        }

        $payload = [
            'portfolio_id' => $portfolio->id,
            'portfolio_scope' => $portfolio->id,
            'broker_server' => $portfolio->broker_server,
            'symbol_original' => $symbol,
            'canonical_symbol' => SymbolSpec::canonicalize($symbol),
            'contract_size' => (float) ($spec['contract_size'] ?? $spec['trade_contract_size'] ?? 0),
            'tick_size' => (float) ($spec['tick_size'] ?? $spec['trade_tick_size'] ?? 0),
            'tick_value' => (float) ($spec['tick_value'] ?? $spec['trade_tick_value'] ?? 0),
            'point' => $spec['point'] ?? null,
            'digits' => $spec['digits'] ?? null,
            'volume_min' => $spec['volume_min'] ?? null,
            'volume_max' => $spec['volume_max'] ?? null,
            'volume_step' => $spec['volume_step'] ?? null,
            'profit_currency' => $spec['profit_currency'] ?? null,
            'margin_currency' => $spec['margin_currency'] ?? null,
            'base_currency' => $spec['base_currency'] ?? null,
            'quote_currency' => $spec['quote_currency'] ?? null,
            'trade_calc_mode' => $spec['trade_calc_mode'] ?? null,
            'source' => 'mt5',
            'last_synced_at' => now(),
            'raw_payload' => $spec,
        ];

        if (! Schema::hasColumn('symbol_specs', 'broker_server')) {
            unset($payload['broker_server']);
        }

        foreach (['volume_min', 'volume_max', 'volume_step', 'margin_currency', 'trade_calc_mode', 'raw_payload'] as $optionalColumn) {
            if (! Schema::hasColumn('symbol_specs', $optionalColumn)) {
                unset($payload[$optionalColumn]);
            }
        }

        SymbolSpec::updateOrCreate(
            [
                'portfolio_scope' => $portfolio->id,
                'symbol_key' => $symbol,
            ],
            $payload
        );
    }
}
