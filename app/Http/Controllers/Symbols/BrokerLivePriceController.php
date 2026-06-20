<?php

namespace App\Http\Controllers\Symbols;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Services\MarketPriceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BrokerLivePriceController extends Controller
{
    private const LAST_KNOWN_TTL = 86400;

    public function __construct(
        private readonly MarketPriceService $marketPriceService
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $portfolio = $this->resolvePortfolio($request);

        if (! $portfolio) {
            return response()->json([
                'success' => false,
                'connected' => false,
                'is_stale' => true,
                'timestamp' => null,
                'prices' => [],
            ]);
        }

        $payload = mq5()->getPayload($portfolio);
        $requestedSymbols = $this->requestedSymbols($request);
        $prices = $this->mt5Prices($payload, $requestedSymbols, $portfolio);

        $missingSymbols = $this->missingSymbols($requestedSymbols, $prices);
        $externalPrices = $this->externalPrices($missingSymbols, $portfolio);
        $prices = array_replace($prices, $externalPrices);

        $missingSymbols = $this->missingSymbols($requestedSymbols, $prices);
        $prices = array_replace($prices, $this->lastKnownPrices($missingSymbols, $portfolio));

        return response()->json([
            'success' => true,
            'connected' => (bool) ($payload['connected'] ?? false),
            'is_stale' => (bool) ($payload['is_stale'] ?? false),
            'timestamp' => $payload['timestamp'] ?? null,
            'prices' => $prices,
        ]);
    }

    private function resolvePortfolio(Request $request): ?Portfolio
    {
        $user = $request->user();
        $portfolioId = $request->integer('portfolio_id');

        if (! $user) {
            return null;
        }

        if ($portfolioId > 0) {
            return $user->portfolios()->findOrFail($portfolioId);
        }

        return $user->portfolios()
            ->orderByDesc('is_default')
            ->orderByDesc('created_at')
            ->first();
    }

    /**
     * @return array<int, string>
     */
    private function requestedSymbols(Request $request): array
    {
        return collect(explode(',', (string) $request->query('symbols', '')))
            ->map(fn (string $symbol) => strtoupper(trim($symbol)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $requestedSymbols
     * @return array<string, array<string, mixed>>
     */
    private function mt5Prices(array $payload, array $requestedSymbols, Portfolio $portfolio): array
    {
        $prices = [];

        foreach (($payload['symbols'] ?? []) as $row) {
            $brokerSymbol = strtoupper(trim((string) ($row['symbol'] ?? '')));

            if ($brokerSymbol === '') {
                continue;
            }

            $canonicalSymbol = SymbolSpec::canonicalize($brokerSymbol);
            $isRequested = $requestedSymbols === []
                || in_array($brokerSymbol, $requestedSymbols, true)
                || ($canonicalSymbol !== null && in_array($canonicalSymbol, $requestedSymbols, true));

            if (! $isRequested) {
                continue;
            }

            $price = $this->presentPrice(
                row: $row,
                symbol: $brokerSymbol,
                matchedSymbol: $brokerSymbol,
                canonicalSymbol: $canonicalSymbol,
                source: 'mt5',
                sourceLabel: 'Broker Live',
                isStale: (bool) ($payload['is_stale'] ?? false),
                quotedAt: $payload['timestamp'] ?? null,
            );

            $prices[$brokerSymbol] = $price;
            $this->rememberLastKnown($portfolio, $brokerSymbol, $price);

            if ($canonicalSymbol !== null && in_array($canonicalSymbol, $requestedSymbols, true) && ! isset($prices[$canonicalSymbol])) {
                $canonicalPrice = [
                    ...$price,
                    'symbol' => $canonicalSymbol,
                    'matched_symbol' => $brokerSymbol,
                ];

                $prices[$canonicalSymbol] = $canonicalPrice;
                $this->rememberLastKnown($portfolio, $canonicalSymbol, $canonicalPrice);
            }
        }

        return $prices;
    }

    /**
     * @param  array<int, string>  $requestedSymbols
     * @param  array<string, array<string, mixed>>  $prices
     * @return array<int, string>
     */
    private function missingSymbols(array $requestedSymbols, array $prices): array
    {
        if ($requestedSymbols === []) {
            return [];
        }

        return collect($requestedSymbols)
            ->reject(fn (string $symbol) => isset($prices[$symbol]) && ($prices[$symbol]['price'] ?? null) !== null)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $symbols
     * @return array<string, array<string, mixed>>
     */
    private function externalPrices(array $symbols, Portfolio $portfolio): array
    {
        if ($symbols === []) {
            return [];
        }

        $specs = $this->specsForSymbols($symbols, $portfolio);
        $requests = [];

        foreach ($symbols as $symbol) {
            $canonical = $this->canonicalFor($symbol, $specs);
            $type = $this->externalType($canonical, $specs[$symbol] ?? $specs[$canonical] ?? null);
            $externalSymbol = $this->externalSymbol($canonical, $type);

            if ($externalSymbol === '') {
                continue;
            }

            $requests[$type][$externalSymbol][] = [
                'symbol' => $symbol,
                'canonical' => $canonical,
            ];
        }

        $prices = [];

        foreach ($requests as $type => $itemsByExternalSymbol) {
            $externalSymbols = array_keys($itemsByExternalSymbol);
            $externalData = $this->marketPriceService->getCachedPrices($type, $externalSymbols);

            foreach ($itemsByExternalSymbol as $externalSymbol => $items) {
                $quote = $externalData[$externalSymbol] ?? null;

                if (! is_array($quote) || ! isset($quote['price']) || ! is_numeric($quote['price'])) {
                    continue;
                }

                foreach ($items as $item) {
                    $price = $this->presentPrice(
                        row: [
                            'price' => $quote['price'],
                            'change' => $quote['change'] ?? 0,
                            'external_symbol' => $externalSymbol,
                            'provider_type' => $type,
                        ],
                        symbol: $item['symbol'],
                        matchedSymbol: $externalSymbol,
                        canonicalSymbol: $item['canonical'],
                        source: 'external',
                        sourceLabel: 'Indicative External',
                        isStale: false,
                        quotedAt: now()->toISOString(),
                    );

                    $prices[$item['symbol']] = $price;
                    $this->rememberLastKnown($portfolio, $item['symbol'], $price);
                }
            }
        }

        return $prices;
    }

    /**
     * @param  array<int, string>  $symbols
     * @return array<string, SymbolSpec>
     */
    private function specsForSymbols(array $symbols, Portfolio $portfolio): array
    {
        $canonicals = collect($symbols)->map(fn (string $symbol) => SymbolSpec::canonicalize($symbol))->unique()->values();

        return SymbolSpec::query()
            ->where('portfolio_scope', $portfolio->id)
            ->where(function ($query) use ($symbols, $canonicals) {
                $query->whereIn('symbol_key', $symbols)
                    ->orWhereIn('symbol_original', $symbols)
                    ->orWhereIn('canonical_symbol', $canonicals);
            })
            ->get()
            ->flatMap(function (SymbolSpec $spec) {
                return collect([
                    strtoupper((string) $spec->symbol_key) => $spec,
                    strtoupper((string) $spec->symbol_original) => $spec,
                    strtoupper((string) $spec->canonical_symbol) => $spec,
                ])->filter(fn ($value, $key) => $key !== '');
            })
            ->all();
    }

    /**
     * @param  array<string, SymbolSpec>  $specs
     */
    private function canonicalFor(string $symbol, array $specs): string
    {
        $symbol = strtoupper($symbol);
        $spec = $specs[$symbol] ?? null;

        if ($spec?->canonical_symbol) {
            return strtoupper($spec->canonical_symbol);
        }

        return SymbolSpec::canonicalize($symbol);
    }

    private function externalType(string $canonical, ?SymbolSpec $spec = null): string
    {
        $rawPath = strtoupper((string) data_get($spec?->raw_payload, 'path', ''));
        $calcMode = strtoupper((string) ($spec?->trade_calc_mode ?? ''));

        if (str_contains($rawPath, 'CRYPTO') || preg_match('/^(BTC|ETH|BNB|SOL|XRP|ADA|DOGE|LTC|BCH|DOT|AVAX|LINK|TRX|TON|MATIC|USDT|USDC)/', $canonical)) {
            return 'crypto';
        }

        if (str_starts_with($canonical, 'XAU') || str_starts_with($canonical, 'XAG') || in_array($canonical, ['GOLD', 'SILVER'], true)) {
            return 'metal';
        }

        if (in_array($canonical, ['USOIL', 'UKOIL', 'XTIUSD', 'XBRUSD', 'WTI', 'BRENT', 'OIL', 'NGAS'], true)) {
            return 'commodity';
        }

        if (in_array($canonical, ['US30', 'DJI', 'DJ30', 'NAS100', 'USTEC', 'NDX', 'SPX500', 'US500', 'SPX', 'GER40', 'DE40', 'UK100', 'JP225', 'HK50'], true)) {
            return 'stock';
        }

        if ($calcMode === 'FOREX' || preg_match('/^[A-Z]{6}$/', $canonical)) {
            return 'forex';
        }

        return 'stock';
    }

    private function externalSymbol(string $canonical, string $type): string
    {
        $canonical = strtoupper($canonical);

        return match ($canonical) {
            'US30', 'DJ30' => 'DJI',
            'NAS100', 'USTEC' => 'NDX',
            'SPX500', 'US500' => 'SPX',
            'USOIL', 'XTIUSD', 'WTI' => 'OIL',
            'UKOIL', 'XBRUSD', 'BRENT' => 'BRENT',
            default => $canonical,
        };
    }

    /**
     * @param  array<int, string>  $symbols
     * @return array<string, array<string, mixed>>
     */
    private function lastKnownPrices(array $symbols, Portfolio $portfolio): array
    {
        $prices = [];

        foreach ($symbols as $symbol) {
            $price = Cache::get($this->lastKnownKey($portfolio, $symbol));

            if (! is_array($price)) {
                $canonical = SymbolSpec::canonicalize($symbol);
                $price = Cache::get($this->lastKnownKey($portfolio, $canonical));
            }

            if (! is_array($price)) {
                continue;
            }

            $prices[$symbol] = [
                ...$price,
                'symbol' => $symbol,
                'source' => 'stale',
                'source_label' => 'Stale Quote',
                'is_stale' => true,
            ];
        }

        return $prices;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function presentPrice(
        array $row,
        string $symbol,
        string $matchedSymbol,
        ?string $canonicalSymbol,
        string $source,
        string $sourceLabel,
        bool $isStale,
        ?string $quotedAt,
    ): array {
        $bid = $this->number($row['bid'] ?? null);
        $ask = $this->number($row['ask'] ?? null);
        $last = $this->number($row['last'] ?? null);
        $spread = $this->number($row['spread'] ?? null);
        $price = $bid ?? $last ?? $ask ?? $this->number($row['price'] ?? null);

        return [
            'symbol' => $symbol,
            'matched_symbol' => $matchedSymbol,
            'canonical_symbol' => $canonicalSymbol,
            'price' => $price,
            'bid' => $bid,
            'ask' => $ask,
            'last' => $last,
            'spread' => $spread,
            'change' => $this->number($row['change'] ?? null),
            'source' => $source,
            'source_label' => $sourceLabel,
            'is_stale' => $isStale,
            'quoted_at' => $quotedAt,
            'raw' => $row,
        ];
    }

    /**
     * @param  array<string, mixed>  $price
     */
    private function rememberLastKnown(Portfolio $portfolio, string $symbol, array $price): void
    {
        if (($price['price'] ?? null) === null) {
            return;
        }

        Cache::put($this->lastKnownKey($portfolio, $symbol), $price, self::LAST_KNOWN_TTL);
    }

    private function lastKnownKey(Portfolio $portfolio, string $symbol): string
    {
        return 'quote:last-known:'.$portfolio->id.':'.strtoupper($symbol);
    }

    private function number(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
