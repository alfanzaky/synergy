<?php

namespace App\Http\Controllers\Trade;

use App\Http\Controllers\Controller;
use App\Http\Requests\Trade\CloseTradeRequest;
use App\Http\Requests\Trade\StoreTradeRequest;
use App\Http\Requests\Trade\TradeHistoryRequest;
use App\Http\Requests\Trade\UpdateTradeRequest;
use App\Http\Resources\TradeResource;
use App\Http\Resources\PendingOrderResource;
use App\Models\PendingOrder;
use App\Models\Portfolio;
use App\Models\Symbol;
use App\Models\SymbolSpec;
use App\Models\Trade;
use App\Services\PortfolioService;
use App\Services\TradeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TradeController extends Controller
{
    public function __construct(
        private TradeService $tradeService,
        private PortfolioService $portfolioService
    ) {}

    /**
     * Display a listing of live trades.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $defaultPortfolio = $this->portfolioService->getDefaultPortfolio($user->id);
        $portfolioId = $request->get('portfolio_id', $defaultPortfolio?->id);

        if (! $portfolioId) {
            return Inertia::render('Trade/LiveTrade', [
                'trades' => [],
                'pendingOrders' => [],
                'filters' => $request->all(),
            ]);
        }

        $filters = $request->only(['search', 'symbol', 'type']);

        // Normalise: 'search' dan 'symbol' keduanya berlaku sebagai filter simbol
        $filters['symbol'] = $filters['symbol'] ?? $filters['search'] ?? null;

        $trades = $this->tradeService->getOpenTrades($user->id, $portfolioId, $filters);

        $pendingOrders = PendingOrder::where('portfolio_id', $portfolioId)
            ->with('portfolio:id,name,currency')
            ->orderByDesc('placed_at')
            ->get();

        return Inertia::render('Trade/LiveTrade', [
            'trades' => TradeResource::collection($trades),
            'pendingOrders' => PendingOrderResource::collection($pendingOrders),
            'filters' => $request->all(),
        ]);
    }

    /**
     * Display a listing of closed trades.
     */
    public function history(TradeHistoryRequest $request): Response
    {
        $user = $request->user();

        // Ambil portfolio aktif (yang sedang dipilih di sidebar)
        $activePortfolio = $user->portfolios()->where('is_default', true)->first()
            ?? $user->portfolios()->first();

        $filters = $request->getFilters();

        // Inject portfolio_id aktif ke filters agar data terskop per-portfolio
        if ($activePortfolio) {
            $filters['portfolio_id'] = $activePortfolio->id;
        }

        $trades = $this->tradeService->getClosedTrades($user->id, $filters, 15);

        return Inertia::render('Trade/FinishedTrade', [
            'trades' => Inertia::defer(fn () => TradeResource::collection($trades)),
            'filters' => $request->validated(),
        ]);
    }

    /**
     * Show the form for creating a new trade.
     */
    public function create(Request $request): Response
    {
        $user = $request->user();

        $portfolioIds = $user->portfolios()->pluck('id');
        $symbolSpecsExact = [
            'portfolio' => [],
            'global' => [],
        ];
        $symbolSpecsCanonical = [
            'portfolio' => [],
            'global' => [],
        ];

        if ($portfolioIds->isNotEmpty()) {
            $specs = SymbolSpec::query()
                ->where('portfolio_scope', 0)
                ->orWhereIn('portfolio_scope', $portfolioIds)
                ->orderBy('id')
                ->get();

            foreach ($specs as $spec) {
                $payload = [
                    'id' => $spec->id,
                    'symbol_key' => $spec->symbol_key,
                    'canonical_symbol' => $spec->canonical_symbol,
                    'tick_size' => (float) $spec->tick_size,
                    'tick_value' => (float) $spec->tick_value,
                    'source' => $spec->source,
                    'confidence' => $spec->confidenceLabel(),
                    'portfolio_id' => $spec->portfolio_id,
                    'portfolio_scope' => $spec->portfolio_scope,
                ];

                if ((int) $spec->portfolio_scope === 0) {
                    $symbolSpecsExact['global'][$spec->symbol_key] = $payload;
                    $symbolSpecsCanonical['global'][$spec->canonical_symbol] ??= $payload;

                    continue;
                }

                $portfolioScope = (string) $spec->portfolio_scope;
                $symbolSpecsExact['portfolio'][$portfolioScope][$spec->symbol_key] = $payload;
                $symbolSpecsCanonical['portfolio'][$portfolioScope][$spec->canonical_symbol] ??= $payload;
            }
        }

        $symbolCatalog = Symbol::query()
            ->where('is_active', true)
            ->orderBy('symbol')
            ->limit(250)
            ->get(['id', 'symbol', 'name', 'type', 'source', 'price'])
            ->map(fn (Symbol $symbol) => [
                'id' => $symbol->id,
                'symbol' => $symbol->symbol,
                'name' => $symbol->name,
                'type' => $symbol->type,
                'source' => $symbol->source,
                'price' => $symbol->price !== null ? (float) $symbol->price : null,
            ])
            ->values();

        return Inertia::render('Trade/Create', [
            'portfolios' => $user->portfolios()->select('id', 'name')->get(),
            'symbolSpecs' => $symbolSpecsExact['global'],
            'symbolSpecsExact' => $symbolSpecsExact,
            'symbolSpecsCanonical' => $symbolSpecsCanonical,
            'symbolCatalog' => $symbolCatalog,
        ]);
    }

    /**
     * Store a newly created trade in storage.
     */
    public function store(StoreTradeRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $portfolio = Portfolio::query()->findOrFail($validated['portfolio_id']);

        $this->authorize('update', $portfolio);

        $validated['user_id'] = $request->user()->id;

        if (($validated['status'] ?? 'closed') === 'closed') {
            $this->tradeService->createClosedTrade($validated);

            return redirect()->route('trades.history')
                ->with('success', 'Closed trade logged successfully.');
        }

        $this->tradeService->createTrade($validated);

        return redirect()->route('trades.index')
            ->with('success', 'Open trade created successfully.');
    }

    /**
     * Update the specified trade in storage.
     */
    public function update(UpdateTradeRequest $request, Trade $trade): RedirectResponse
    {
        $this->authorize('update', $trade);

        $this->tradeService->updateTrade($trade, $request->validated());

        return redirect()->route('trades.index')
            ->with('success', 'Trade updated successfully.');
    }

    /**
     * Close the specified trade.
     */
    public function close(CloseTradeRequest $request, Trade $trade): RedirectResponse
    {
        $this->authorize('close', $trade);

        $this->tradeService->closeTrade($trade, $request->validated());

        return redirect()->route('trades.history')
            ->with('success', 'Trade closed successfully.');
    }

    /**
     * Remove the specified trade from storage.
     */
    public function destroy(Request $request, Trade $trade): RedirectResponse
    {
        $this->authorize('delete', $trade);

        $tradeSymbol = $trade->symbol;
        $this->tradeService->deleteTrade($trade);

        return redirect()->route('trades.index')
            ->with('success', "Trade {$tradeSymbol} deleted successfully.");
    }
}
