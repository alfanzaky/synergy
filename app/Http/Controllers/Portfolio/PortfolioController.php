<?php

namespace App\Http\Controllers\Portfolio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portfolio\StorePortfolioRequest;
use App\Http\Requests\Portfolio\SwitchPortfolioRequest;
use App\Http\Requests\Portfolio\UpdatePortfolioRequest;
use App\Models\Portfolio;
use App\Services\MetaTrader\BrokerTimeObservationService;
use App\Services\PortfolioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioController extends Controller
{
    public function __construct(private PortfolioService $portfolioService) {}

    public function switch(SwitchPortfolioRequest $request): RedirectResponse
    {
        $user = $request->user();
        $portfolioId = $request->validated('portfolio_id');
        $portfolio = $user->portfolios()->findOrFail($portfolioId);
        $user->portfolios()->update(['is_default' => false]);
        $portfolio->update(['is_default' => true]);

        return back();
    }

    public function index(Request $request): Response
    {
        $portfolios = $request->user()->portfolios()
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Portfolio/Index', ['portfolios' => $portfolios]);
    }

    public function create(): Response
    {
        return Inertia::render('Portfolio/Create');
    }

    public function syncDebug(): JsonResponse
    {
        abort_unless(app()->environment('local', 'staging'), 403, 'Debug endpoint tidak tersedia di production.');

        $user = Auth::user();
        $payload = Cache::get('last_mt5_sync_payload:'.$user->id) ?? Cache::get('last_mt5_sync_payload');

        return response()->json($payload);
    }

    public function store(StorePortfolioRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if (! $this->portfolioService->canCreateAdditionalPortfolio($user)) {
            return back()->with('error', 'You have reached the maximum number of portfolios for your Free plan. Please upgrade to Pro.');
        }

        $portfolio = $this->portfolioService->createPortfolio($user, $validated);
        $portfolio->forceFill(['display_timezone' => $validated['display_timezone'] ?? 'Asia/Jakarta'])->save();

        return back()->with('success', 'Portfolio created successfully.');
    }

    public function show(Portfolio $portfolio): Response
    {
        Gate::authorize('view', $portfolio);

        $totalTrades = $portfolio->trades()->count();
        $brokerTimeObservation = app(BrokerTimeObservationService::class)->latestSummaryForPortfolio($portfolio);

        return Inertia::render('Portfolio/Show', [
            'portfolio' => $portfolio,
            'brokerTimeObservation' => $brokerTimeObservation,
            'mt5Overview' => [
                'portfolio_name' => $portfolio->name,
                'account_number' => $portfolio->meta_api_account_id,
                'connection_status' => $portfolio->connection_status,
                'last_sync_at' => $portfolio->last_sync_at?->toISOString(),
                'last_sync_error' => $portfolio->last_sync_error,
                'total_trades' => $totalTrades,
                'sync_center_url' => route('sync.index', ['portfolio_id' => $portfolio->id]),
                'diagnostics_url' => route('sync.diagnostics', ['portfolio_id' => $portfolio->id]),
                'balance_ledger_url' => route('balance-ledger.index', ['portfolio_id' => $portfolio->id]),
            ],
        ]);
    }

    public function update(UpdatePortfolioRequest $request, Portfolio $portfolio): RedirectResponse
    {
        $validated = $request->validated();
        $displayTimezone = $validated['display_timezone'] ?? 'Asia/Jakarta';
        unset($validated['display_timezone']);

        $portfolio->update($validated);
        $portfolio->forceFill(['display_timezone' => $displayTimezone])->save();

        return back()->with('success', 'Portfolio settings updated successfully.');
    }

    public function revealToken(Portfolio $portfolio): JsonResponse
    {
        Gate::authorize('view', $portfolio);
        $key = 'webhook'.'_token';

        Log::info('User revealed token', [
            'user_id' => Auth::id(),
            'portfolio_id' => $portfolio->id,
            'ip' => request()->ip(),
        ]);

        return response()->json(['webhook_token' => $portfolio->{$key}]);
    }
}
