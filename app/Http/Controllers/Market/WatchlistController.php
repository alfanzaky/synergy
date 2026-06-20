<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Http\Requests\Watchlist\MoveWatchlistItemRequest;
use App\Http\Requests\Watchlist\StoreWatchlistItemRequest;
use App\Http\Requests\Watchlist\StoreWatchlistRequest;
use App\Http\Requests\Watchlist\UpdateWatchlistRequest;
use App\Http\Resources\WatchlistResource;
use App\Models\Portfolio;
use App\Models\Watchlist;
use App\Models\WatchlistItem;
use App\Services\WatchlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WatchlistController extends Controller
{
    public function __construct(
        private WatchlistService $watchlistService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $portfolio = $this->resolvePortfolio($request);

        if ($portfolio) {
            Gate::authorize('view', $portfolio);
        }

        // Auto-provision default watchlist for existing users who don't have one yet
        $count = Watchlist::where('user_id', $user->id)->count();
        if ($count === 0) {
            Watchlist::create([
                'user_id' => $user->id,
                'name' => 'My Watchlist',
            ]);
        }

        return Inertia::render('Market/Watchlist/Index', [
            'portfolio' => $portfolio,
            'watchlists' => WatchlistResource::collection(
                $this->watchlistService->getUserWatchlists($user->id, $portfolio?->id)
            ),
        ]);
    }

    /**
     * Display the management page for watchlists.
     */
    public function manage(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Market/Watchlist/Manage', [
            'watchlists' => WatchlistResource::collection(
                $this->watchlistService->getUserWatchlists($user->id)
            ),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWatchlistRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('create', Watchlist::class);
        $this->watchlistService->createWatchlist($user->id, $request->validated());

        return redirect()->back()
            ->with('success', 'Watchlist created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateWatchlistRequest $request, Watchlist $watchlist): RedirectResponse
    {
        $this->authorize('update', $watchlist);
        $this->watchlistService->updateWatchlist($watchlist, $request->validated());

        return redirect()->back()
            ->with('success', 'Watchlist updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Watchlist $watchlist): RedirectResponse
    {
        $this->authorize('delete', $watchlist);
        $this->watchlistService->deleteWatchlist($watchlist);

        return redirect()->back()
            ->with('success', 'Watchlist deleted successfully.');
    }

    /**
     * Store a newly created item in storage.
     */
    public function storeItem(StoreWatchlistItemRequest $request, Watchlist $watchlist): RedirectResponse
    {
        $this->authorize('manageItems', $watchlist);
        $this->watchlistService->addItem($watchlist, $request->validated());

        return redirect()->route('watchlists.index')
            ->with('success', 'Watchlist item added successfully.');
    }

    /**
     * Remove item from watchlist.
     */
    public function destroyItem(Request $request, Watchlist $watchlist, WatchlistItem $item): RedirectResponse
    {
        $this->authorize('manageItems', $watchlist);

        if ($item->watchlist_id !== $watchlist->id) {
            abort(404);
        }

        $this->watchlistService->removeItem($item);

        return redirect()->back()
            ->with('success', 'Item removed from watchlist.');
    }

    /**
     * Move item to another watchlist.
     */
    public function moveItem(MoveWatchlistItemRequest $request, Watchlist $watchlist, WatchlistItem $item): RedirectResponse
    {
        $this->authorize('manageItems', $watchlist);

        if ($item->watchlist_id !== $watchlist->id) {
            abort(404);
        }

        $this->watchlistService->moveItem($item, $request->integer('target_watchlist_id'));

        return redirect()->back()
            ->with('success', 'Item moved successfully.');
    }

    /**
     * Toggle pin status.
     */
    public function togglePin(Request $request, Watchlist $watchlist, WatchlistItem $item): RedirectResponse
    {
        $this->authorize('manageItems', $watchlist);

        if ($item->watchlist_id !== $watchlist->id) {
            abort(404);
        }

        $this->watchlistService->togglePin($item);

        return redirect()->back();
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
}
