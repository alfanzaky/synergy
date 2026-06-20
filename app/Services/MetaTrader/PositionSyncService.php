<?php

namespace App\Services\MetaTrader;

use App\Enums\TradeStatus;
use App\Enums\TradeType;
use App\Events\MT5DataStreamed;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Services\TimezoneService;

class PositionSyncService
{
    public function __construct(
        private readonly TimezoneService $timezoneService,
    ) {}

    public function sync(Portfolio $portfolio, array $positions, ?string $accountCurrency = null): array
    {
        $activeExternalIds = [];

        if (empty($positions)) {
            return $activeExternalIds;
        }

        $rows = [];
        $now = now();
        $currency = $accountCurrency ?? $portfolio->currency;

        foreach ($positions as $pos) {
            $ticket = (string) ($pos['ticket'] ?? '');

            if (! $ticket) {
                continue;
            }

            $activeExternalIds[] = $ticket;

            $rows[] = [
                'portfolio_id' => $portfolio->id,
                'external_id' => $ticket,
                'user_id' => $portfolio->user_id,
                'symbol' => strtoupper($pos['symbol'] ?? ''),
                'type' => $this->resolveTradeType($pos['type'] ?? 'buy')->value,
                'volume' => (float) ($pos['volume'] ?? 0),
                'entry_price' => (float) ($pos['price_open'] ?? 0),
                'sl' => (float) ($pos['sl'] ?? 0),
                'tp' => (float) ($pos['tp'] ?? 0),
                'profit_loss' => Mt5MoneyNormalizer::normalize($pos['profit'] ?? 0, $currency),
                'status' => TradeStatus::OPEN,
                'opened_at' => $this->timezoneService->getWibTimeFromBrokerTime(
                    (int) ($pos['time_open'] ?? time()),
                    $portfolio->broker_timezone ?? 0
                ),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (! empty($rows)) {
            Trade::upsert(
                $rows,
                ['portfolio_id', 'external_id'],
                ['user_id', 'symbol', 'type', 'volume', 'entry_price', 'sl', 'tp', 'profit_loss', 'status', 'opened_at', 'updated_at']
            );
        }

        return $activeExternalIds;
    }

    public function broadcast(Portfolio $portfolio, array $data): void
    {
        if (! isset($data['positions'])) {
            return;
        }

        $currency = Mt5MoneyNormalizer::rawCurrencyFromPayload($data, $portfolio->currency);

        $positions = collect($data['positions'])->map(fn ($p) => [
            'ticket' => $p['ticket'] ?? $p['position'] ?? null,
            'symbol' => $p['symbol'] ?? null,
            'type' => strtolower($p['type'] ?? 'buy'),
            'volume' => (float) ($p['volume'] ?? 0),
            'price_open' => (float) ($p['price_open'] ?? 0),
            'price_current' => (float) ($p['price_current'] ?? 0),
            'sl' => (float) ($p['sl'] ?? 0),
            'tp' => (float) ($p['tp'] ?? 0),
            'profit' => Mt5MoneyNormalizer::normalize($p['profit'] ?? 0, $currency),
            'time_open' => (int) ($p['time_open'] ?? 0),
        ])->values()->all();

        MT5DataStreamed::dispatch($portfolio->id, 'trades', [
            'positions' => $positions,
            'broker_sequence' => $data['broker_sequence'] ?? 0,
            'broker_timestamp_ms' => $data['broker_timestamp_ms'] ?? 0,
        ]);
    }

    public function resolveTradeType(string $raw): TradeType
    {
        return strtolower($raw) === 'buy' ? TradeType::BUY : TradeType::SELL;
    }
}
