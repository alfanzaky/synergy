<?php

namespace App\Services\Symbols;

use App\Enums\SymbolSpecHealthStatus;
use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Models\Trade;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Throwable;

class SymbolSpecsHealthService
{
    public function __construct(
        private SymbolSpecPayloadPresenter $presenter,
    ) {}

    public function forPortfolio(?Portfolio $portfolio): array
    {
        if (! $portfolio) {
            return $this->empty();
        }

        $tradeSymbols = $this->tradeSymbols($portfolio)
            ->keyBy(fn (object $row): string => strtoupper((string) $row->symbol_key));

        $specs = SymbolSpec::query()
            ->where('portfolio_scope', $portfolio->id)
            ->orderByRaw('UPPER(symbol_key)')
            ->get();

        $specsBySymbol = $specs->keyBy(fn (SymbolSpec $spec): string => strtoupper((string) $spec->symbol_key));

        $specRows = $specs
            ->map(fn (SymbolSpec $spec): array => $this->rowForSpec(
                $spec,
                $tradeSymbols->get(strtoupper((string) $spec->symbol_key))
            ))
            ->toBase();

        $missingTradeRows = $tradeSymbols
            ->reject(fn (object $row, string $symbol): bool => $specsBySymbol->has($symbol))
            ->map(fn (object $row): array => $this->rowForMissingTradeSymbol($row))
            ->toBase();

        $rows = $specRows
            ->merge($missingTradeRows)
            ->sortBy(fn (array $row): array => [$this->statusSort($row['status']), $row['symbol']])
            ->values();

        return [
            'summary' => [
                'total_symbols' => $rows->count(),
                'total_trade_symbols' => $tradeSymbols->count(),
                'total_broker_specs' => $specs->count(),
                'synced_specs' => $rows->where('status', SymbolSpecHealthStatus::SYNCED->value)->count(),
                'missing_specs' => $rows->where('status', SymbolSpecHealthStatus::MISSING->value)->count(),
                'stale_specs' => $rows->where('status', SymbolSpecHealthStatus::STALE->value)->count(),
            ],
            'symbols' => $rows->all(),
        ];
    }

    private function empty(): array
    {
        return [
            'summary' => [
                'total_symbols' => 0,
                'total_trade_symbols' => 0,
                'total_broker_specs' => 0,
                'synced_specs' => 0,
                'missing_specs' => 0,
                'stale_specs' => 0,
            ],
            'symbols' => [],
        ];
    }

    /**
     * @return Collection<int, object{symbol_key: string, trade_count: int, last_opened_at: string|null, last_closed_at: string|null}>
     */
    private function tradeSymbols(Portfolio $portfolio): Collection
    {
        return Trade::query()
            ->selectRaw('UPPER(symbol) as symbol_key')
            ->selectRaw('COUNT(*) as trade_count')
            ->selectRaw('MAX(opened_at) as last_opened_at')
            ->selectRaw('MAX(closed_at) as last_closed_at')
            ->where('portfolio_id', $portfolio->id)
            ->whereNotNull('symbol')
            ->groupByRaw('UPPER(symbol)')
            ->orderByRaw('UPPER(symbol)')
            ->get()
            ->toBase();
    }

    private function rowForSpec(SymbolSpec $spec, ?object $tradeSymbol): array
    {
        $symbol = strtoupper((string) $spec->symbol_key);
        $status = $this->presenter->status($spec);

        return [
            'symbol' => $symbol,
            'canonical_symbol' => $spec->canonical_symbol ?: SymbolSpec::canonicalize($symbol),
            'status' => $status->value,
            'status_label' => $status->label(),
            'tone' => $status->tone(),
            'has_specs' => true,
            'is_used_in_trades' => $tradeSymbol !== null,
            'trade_count' => (int) ($tradeSymbol->trade_count ?? 0),
            'last_trade_at' => $this->latestTradeDateIso($tradeSymbol),
            'last_synced_at' => $spec->last_synced_at?->toISOString(),
            'spec' => $this->presenter->payload($spec),
        ];
    }

    private function rowForMissingTradeSymbol(object $row): array
    {
        $symbol = strtoupper((string) $row->symbol_key);
        $status = SymbolSpecHealthStatus::MISSING;

        return [
            'symbol' => $symbol,
            'canonical_symbol' => SymbolSpec::canonicalize($symbol),
            'status' => $status->value,
            'status_label' => $status->label(),
            'tone' => $status->tone(),
            'has_specs' => false,
            'is_used_in_trades' => true,
            'trade_count' => (int) $row->trade_count,
            'last_trade_at' => $this->latestTradeDateIso($row),
            'last_synced_at' => null,
            'spec' => null,
        ];
    }

    private function statusSort(string $status): int
    {
        return match ($status) {
            SymbolSpecHealthStatus::MISSING->value => 0,
            SymbolSpecHealthStatus::STALE->value => 1,
            SymbolSpecHealthStatus::SYNCED->value => 2,
            default => 3,
        };
    }

    private function latestTradeDateIso(?object $row): ?string
    {
        if (! $row) {
            return null;
        }

        $openedAt = $this->parseDate($row->last_opened_at ?? null);
        $closedAt = $this->parseDate($row->last_closed_at ?? null);

        return collect([$openedAt, $closedAt])
            ->filter()
            ->sortByDesc(fn (CarbonInterface $date): int => $date->getTimestamp())
            ->first()?->toISOString();
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! $value) {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return CarbonImmutable::instance($value);
        }

        try {
            return CarbonImmutable::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }
}
