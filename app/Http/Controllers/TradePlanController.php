<?php

namespace App\Http\Controllers;

use App\Http\Requests\TradePlan\StoreTradePlanRequest;
use App\Http\Requests\TradePlan\UpdateTradePlanRequest;
use App\Models\TradePlan;
use App\Services\Trading\TradePlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TradePlanController extends Controller
{
    public function __construct(
        private readonly TradePlanService $tradePlanService,
    ) {}

    /**
     * List the authenticated user's trade plans.
     *
     * Supports filters: portfolio_id, status, bias, symbol.
     * Returns JSON for API requests, and renders an Inertia view for web navigation.
     *
     * @return JsonResponse|Response
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', TradePlan::class);

        $query = TradePlan::with('portfolio')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc');

        if ($request->filled('portfolio_id')) {
            $query->where('portfolio_id', $request->integer('portfolio_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('bias')) {
            // Filter by both legacy bias and new market_bias fields
            $biasValue = (string) $request->input('bias');
            $query->where(function ($q) use ($biasValue) {
                $q->where('market_bias', $biasValue)
                  ->orWhere(function ($q2) use ($biasValue) {
                      $q2->whereNull('market_bias')->where('bias', $biasValue);
                  });
            });
        }

        if ($request->filled('symbol')) {
            $symbol = strtoupper((string) $request->input('symbol'));
            $query->where('symbol', 'like', "%{$symbol}%");
        }

        $summaryQuery = clone $query;
        $summary = [
            'total'         => (clone $summaryQuery)->count(),
            'active'        => (clone $summaryQuery)->whereIn('status', [
                'draft', 'planned', 'watching', 'waiting', 'ready',
            ])->count(),
            'executed'      => (clone $summaryQuery)->where('status', 'executed')->count(),
            'average_score' => round((clone $summaryQuery)->avg('planning_score') ?? (clone $summaryQuery)->avg('score') ?? 0),
        ];

        $plans = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json($plans);
        }

        $portfolios = $request->user()
            ->portfolios()
            ->select(['id', 'name', 'balance', 'currency'])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return Inertia::render('TradePlan/Index', [
            'plans'      => $plans,
            'portfolios' => $portfolios,
            'summary'    => $summary,
            'filters'    => $request->only(['portfolio_id', 'status', 'bias', 'symbol']),
        ]);
    }

    /**
     * Render the create trade plan wizard.
     */
    public function create(Request $request): Response
    {
        $this->authorize('create', TradePlan::class);

        $portfolios = $request->user()
            ->portfolios()
            ->select(['id', 'name', 'balance', 'currency'])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        // Pass watchlist symbols for quick symbol selection in Step 1
        $watchlistItems = $request->user()
            ->watchlists()
            ->with(['items.symbol'])
            ->get()
            ->flatMap(fn ($wl) => $wl->items)
            ->map(fn ($item) => [
                'symbol'   => $item->symbol?->symbol ?? $item->symbol_text ?? null,
                'name'     => $item->symbol?->name ?? null,
                'watchlist'=> $item->watchlist?->name ?? 'Watchlist',
            ])
            ->filter(fn ($i) => ! empty($i['symbol']))
            ->unique('symbol')
            ->values();

        return Inertia::render('TradePlan/Create', [
            'portfolios'     => $portfolios,
            'watchlistItems' => $watchlistItems,
        ]);
    }

    /**
     * Create a new trade plan.
     */
    public function store(StoreTradePlanRequest $request)
    {
        $plan = $this->tradePlanService->create(
            $request->validated(),
            $request->user()
        );

        if ($request->wantsJson()) {
            return response()->json($plan, 201);
        }

        return redirect()->route('trade-plans.show', $plan->id)
            ->with('success', 'Trade plan created successfully.');
    }

    /**
     * Show a single trade plan.
     */
    public function show(Request $request, TradePlan $tradePlan)
    {
        $this->authorize('view', $tradePlan);

        $tradePlan->load('portfolio');

        if ($request->wantsJson()) {
            return response()->json($tradePlan);
        }

        return Inertia::render('TradePlan/Show', [
            'tradePlan' => $tradePlan,
        ]);
    }

    /**
     * Render the edit trade plan wizard.
     */
    public function edit(Request $request, TradePlan $tradePlan): Response
    {
        $this->authorize('update', $tradePlan);

        if (! $tradePlan->isMutable()) {
            abort(403, 'Only active trade plans can be edited.');
        }

        $portfolios = $request->user()
            ->portfolios()
            ->select(['id', 'name', 'balance', 'currency'])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $watchlistItems = $request->user()
            ->watchlists()
            ->with(['items.symbol'])
            ->get()
            ->flatMap(fn ($wl) => $wl->items)
            ->map(fn ($item) => [
                'symbol'    => $item->symbol?->symbol ?? $item->symbol_text ?? null,
                'name'      => $item->symbol?->name ?? null,
                'watchlist' => $item->watchlist?->name ?? 'Watchlist',
            ])
            ->filter(fn ($i) => ! empty($i['symbol']))
            ->unique('symbol')
            ->values();

        return Inertia::render('TradePlan/Edit', [
            'tradePlan'      => $tradePlan,
            'portfolios'     => $portfolios,
            'watchlistItems' => $watchlistItems,
        ]);
    }

    /**
     * Update a trade plan.
     */
    public function update(UpdateTradePlanRequest $request, TradePlan $tradePlan)
    {
        if (! $tradePlan->isMutable()) {
            if ($request->wantsJson()) {
                return response()->json(['error' => 'Only active trade plans can be edited.'], 403);
            }
            abort(403, 'Only active trade plans can be edited.');
        }

        $plan = $this->tradePlanService->update($tradePlan, $request->validated());

        if ($request->wantsJson()) {
            return response()->json($plan);
        }

        return redirect()->route('trade-plans.show', $plan->id)
            ->with('success', 'Trade plan updated successfully.');
    }

    /**
     * Delete a trade plan.
     */
    public function destroy(Request $request, TradePlan $tradePlan)
    {
        $this->authorize('delete', $tradePlan);

        $tradePlan->delete();

        if ($request->wantsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('trade-plans.index')
            ->with('success', 'Trade plan deleted successfully.');
    }

    /**
     * Cancel a trade plan.
     */
    public function cancel(Request $request, TradePlan $tradePlan)
    {
        $this->authorize('cancel', $tradePlan);

        $plan = $this->tradePlanService->cancel($tradePlan);

        if ($request->wantsJson()) {
            return response()->json($plan);
        }

        return redirect()->route('trade-plans.show', $tradePlan->id)
            ->with('success', 'Trade plan cancelled successfully.');
    }

    /**
     * Invalidate a trade plan (invalidation condition hit).
     */
    public function invalidate(Request $request, TradePlan $tradePlan)
    {
        $this->authorize('update', $tradePlan);

        $plan = $this->tradePlanService->invalidate($tradePlan);

        if ($request->wantsJson()) {
            return response()->json($plan);
        }

        return redirect()->route('trade-plans.show', $tradePlan->id)
            ->with('success', 'Trade plan marked as invalid.');
    }
}
