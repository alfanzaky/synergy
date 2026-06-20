<?php

namespace App\Http\Controllers\Symbols;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Services\Symbols\SymbolSpecsHealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SymbolController extends Controller
{
    public function __construct(
        private SymbolSpecsHealthService $symbolSpecsHealthService,
    ) {}

    public function index(Request $request): Response
    {
        $portfolio = $this->resolvePortfolio($request);

        if ($portfolio) {
            Gate::authorize('view', $portfolio);
        }

        $filters = $this->filters($request);
        $symbolHealth = $this->symbolSpecsHealthService->forPortfolio($portfolio);
        $filteredSymbols = $this->filterSymbols($symbolHealth['symbols'], $filters);
        $symbolHealth['symbols'] = $this->paginateSymbols($filteredSymbols, $request, $filters['per_page']);

        return Inertia::render('Symbols/Index', [
            'portfolio' => $portfolio,
            'symbolHealth' => $symbolHealth,
            'filters' => $filters,
        ]);
    }

    public function createSpec(Request $request): Response
    {
        $user = $request->user();
        $portfolios = $user->portfolios()
            ->select('id', 'name', 'broker_name', 'broker_server', 'currency', 'is_default')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $portfolioId = $request->integer('portfolio_id') ?: $portfolios->first()?->id;
        $portfolio = $portfolios->firstWhere('id', $portfolioId);
        $symbol = $this->normalizeSymbol((string) $request->query('symbol', ''));
        $canonical = $symbol !== '' ? SymbolSpec::canonicalize($symbol) : '';
        $existingSpec = null;

        if ($portfolio && $symbol !== '') {
            $existingSpec = SymbolSpec::query()
                ->where('portfolio_scope', $portfolio->id)
                ->where('symbol_key', $symbol)
                ->first();
        }

        return Inertia::render('Symbols/ManualSpec/Create', [
            'portfolios' => $portfolios,
            'initial' => [
                'portfolio_id' => $portfolio?->id,
                'symbol_original' => $existingSpec?->symbol_original ?? $symbol,
                'canonical_symbol' => $existingSpec?->canonical_symbol ?? $canonical,
                'contract_size' => $this->formatDecimal($existingSpec?->contract_size),
                'tick_size' => $this->formatDecimal($existingSpec?->tick_size),
                'tick_value' => $this->formatDecimal($existingSpec?->tick_value),
                'volume_min' => $this->formatDecimal($existingSpec?->volume_min),
                'volume_max' => $this->formatDecimal($existingSpec?->volume_max),
                'volume_step' => $this->formatDecimal($existingSpec?->volume_step),
                'point' => $this->formatDecimal($existingSpec?->point),
                'digits' => $existingSpec?->digits,
                'profit_currency' => $existingSpec?->profit_currency,
                'margin_currency' => $existingSpec?->margin_currency,
                'base_currency' => $existingSpec?->base_currency,
                'quote_currency' => $existingSpec?->quote_currency,
                'trade_calc_mode' => $existingSpec?->trade_calc_mode,
            ],
            'existingSpec' => $existingSpec ? [
                'id' => $existingSpec->id,
                'source' => $existingSpec->source,
                'updated_at' => $existingSpec->updated_at?->toIso8601String(),
            ] : null,
        ]);
    }

    public function storeSpec(Request $request): RedirectResponse
    {
        $user = $request->user();
        $portfolioIds = $user->portfolios()->pluck('id')->all();

        $validated = $request->validate([
            'portfolio_id' => ['required', 'integer', Rule::in($portfolioIds)],
            'symbol_original' => ['required', 'string', 'max:50'],
            'canonical_symbol' => ['nullable', 'string', 'max:50'],
            'contract_size' => ['required', 'numeric', 'gt:0'],
            'tick_size' => ['required', 'numeric', 'gt:0'],
            'tick_value' => ['required', 'numeric'],
            'volume_min' => ['nullable', 'numeric', 'gte:0'],
            'volume_max' => ['nullable', 'numeric', 'gte:0'],
            'volume_step' => ['nullable', 'numeric', 'gt:0'],
            'point' => ['nullable', 'numeric', 'gt:0'],
            'digits' => ['nullable', 'integer', 'min:0', 'max:12'],
            'profit_currency' => ['nullable', 'string', 'max:10'],
            'margin_currency' => ['nullable', 'string', 'max:10'],
            'base_currency' => ['nullable', 'string', 'max:10'],
            'quote_currency' => ['nullable', 'string', 'max:10'],
            'trade_calc_mode' => ['nullable', 'string', 'max:80'],
        ]);

        $portfolio = Portfolio::query()->findOrFail($validated['portfolio_id']);
        Gate::authorize('update', $portfolio);

        $symbolKey = $this->normalizeSymbol($validated['symbol_original']);
        $canonical = $this->normalizeSymbol($validated['canonical_symbol'] ?? '') ?: SymbolSpec::canonicalize($symbolKey);

        SymbolSpec::query()->updateOrCreate(
            ['portfolio_scope' => $portfolio->id, 'symbol_key' => $symbolKey],
            [
                'portfolio_id' => $portfolio->id,
                'broker_server' => $portfolio->broker_server,
                'symbol_original' => $validated['symbol_original'],
                'canonical_symbol' => $canonical,
                'contract_size' => $validated['contract_size'],
                'tick_size' => $validated['tick_size'],
                'tick_value' => $validated['tick_value'],
                'volume_min' => $validated['volume_min'] ?? null,
                'volume_max' => $validated['volume_max'] ?? null,
                'volume_step' => $validated['volume_step'] ?? null,
                'point' => $validated['point'] ?? null,
                'digits' => $validated['digits'] ?? null,
                'profit_currency' => $this->currencyValue($validated['profit_currency'] ?? null),
                'margin_currency' => $this->currencyValue($validated['margin_currency'] ?? null),
                'base_currency' => $this->currencyValue($validated['base_currency'] ?? null),
                'quote_currency' => $this->currencyValue($validated['quote_currency'] ?? null),
                'trade_calc_mode' => $validated['trade_calc_mode'] ?? null,
                'raw_payload' => ['source' => 'manual', 'saved_at' => now()->toIso8601String()],
                'source' => 'manual',
                'last_synced_at' => null,
            ]
        );

        return redirect()->route('trades.create')->with('success', "Manual specs saved for {$symbolKey}.");
    }

    private function resolvePortfolio(Request $request): ?Portfolio
    {
        $user = $request->user();
        $portfolioId = $request->integer('portfolio_id');

        if ($portfolioId > 0) {
            return Portfolio::query()
                ->where('user_id', $user->id)
                ->findOrFail($portfolioId);
        }

        return $user->portfolios()
            ->orderByDesc('is_default')
            ->orderByDesc('created_at')
            ->first();
    }

    /**
     * @return array{search: string, status: string, used: string, page: int, per_page: int}
     */
    private function filters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'status' => $this->statusFilter($request),
            'used' => $this->usedFilter($request),
            'page' => max(1, $request->integer('page', 1)),
            'per_page' => $this->perPage($request),
        ];
    }

    private function statusFilter(Request $request): string
    {
        $status = (string) $request->query('status', '');

        return in_array($status, ['synced', 'missing', 'stale'], true) ? $status : '';
    }

    private function usedFilter(Request $request): string
    {
        $used = (string) $request->query('used', '');

        return in_array($used, ['yes', 'no'], true) ? $used : '';
    }

    /**
     * @param  array<int, array<string, mixed>>  $symbols
     * @param  array{search: string, status: string, used: string, page: int, per_page: int}  $filters
     * @return array<int, array<string, mixed>>
     */
    private function filterSymbols(array $symbols, array $filters): array
    {
        $search = strtoupper($filters['search']);

        return collect($symbols)
            ->filter(function (array $symbol) use ($filters, $search): bool {
                if ($filters['status'] !== '' && ($symbol['status'] ?? '') !== $filters['status']) {
                    return false;
                }

                if ($filters['used'] === 'yes' && ! ($symbol['is_used_in_trades'] ?? false)) {
                    return false;
                }

                if ($filters['used'] === 'no' && ($symbol['is_used_in_trades'] ?? false)) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $haystack = strtoupper(implode(' ', array_filter([
                    $symbol['symbol'] ?? null,
                    $symbol['canonical_symbol'] ?? null,
                    $symbol['spec']['symbol_original'] ?? null,
                    $symbol['spec']['broker_server'] ?? null,
                ], fn ($value): bool => $value !== null && $value !== '')));

                return str_contains($haystack, $search);
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $symbols
     */
    private function paginateSymbols(array $symbols, Request $request, int $perPage): array
    {
        $page = max(1, $request->integer('page', 1));
        $total = count($symbols);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;
        $items = array_slice($symbols, $offset, $perPage);

        return [
            'data' => array_values($items),
            'meta' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total === 0 ? null : $offset + 1,
                'to' => $total === 0 ? null : $offset + count($items),
                'links' => $this->paginationLinks($request, $page, $lastPage),
            ],
        ];
    }

    /**
     * @return array<int, array{url: string|null, label: string, active: bool}>
     */
    private function paginationLinks(Request $request, int $page, int $lastPage): array
    {
        $links = [];
        $links[] = [
            'url' => $page > 1 ? $this->pageUrl($request, $page - 1) : null,
            'label' => '&laquo; Previous',
            'active' => false,
        ];

        foreach ($this->paginationWindow($page, $lastPage) as $item) {
            if ($item === '...') {
                $links[] = [
                    'url' => null,
                    'label' => '...',
                    'active' => false,
                ];

                continue;
            }

            $links[] = [
                'url' => $this->pageUrl($request, (int) $item),
                'label' => (string) $item,
                'active' => (int) $item === $page,
            ];
        }

        $links[] = [
            'url' => $page < $lastPage ? $this->pageUrl($request, $page + 1) : null,
            'label' => 'Next &raquo;',
            'active' => false,
        ];

        return $links;
    }

    /**
     * @return array<int, int|string>
     */
    private function paginationWindow(int $page, int $lastPage): array
    {
        if ($lastPage <= 7) {
            return range(1, $lastPage);
        }

        $window = [1];
        $start = max(2, $page - 1);
        $end = min($lastPage - 1, $page + 1);

        if ($start > 2) {
            $window[] = '...';
        }

        foreach (range($start, $end) as $number) {
            $window[] = $number;
        }

        if ($end < $lastPage - 1) {
            $window[] = '...';
        }

        $window[] = $lastPage;

        return $window;
    }

    private function pageUrl(Request $request, int $page): string
    {
        return $request->fullUrlWithQuery(['page' => $page]);
    }

    private function perPage(Request $request): int
    {
        return min(100, max(10, $request->integer('per_page', 50)));
    }

    private function normalizeSymbol(string $value): string
    {
        return strtoupper(str_replace(' ', '', trim($value)));
    }

    private function currencyValue(?string $value): ?string
    {
        $value = strtoupper(trim((string) $value));

        return $value !== '' ? $value : null;
    }

    private function formatDecimal(mixed $value): ?string
    {
        return $value !== null ? rtrim(rtrim((string) $value, '0'), '.') : null;
    }
}
