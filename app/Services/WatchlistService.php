<?php

namespace App\Services;

use App\Helpers\CacheHelper;
use App\Models\Symbol;
use App\Models\SymbolSpec;
use App\Models\Watchlist;
use App\Models\WatchlistItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class WatchlistService
{
    public function __construct(
        protected readonly SymbolResolver $symbolResolver
    ) {}

    /**
     * Cache duration in seconds (5 minutes).
     */
    protected const CACHE_DURATION = 300;

    /**
     * Cache tag prefix for user-specific watchlist cache.
     */
    protected const CACHE_TAG_PREFIX = 'user_watchlist';

    /**
     * Create a new watchlist for a user.
     */
    public function createWatchlist(int $userId, array $data): Watchlist
    {
        try {
            $watchlist = Watchlist::create([
                'user_id' => $userId,
                'name' => $data['name'],
            ]);

            // Flush user watchlist cache
            $this->flushUserCache($userId);

            Log::info('Watchlist created', [
                'watchlist_id' => $watchlist->id,
                'user_id' => $userId,
            ]);

            return $watchlist;
        } catch (\Exception $e) {
            Log::error('Failed to create watchlist', [
                'error' => $e->getMessage(),
                'user_id' => $userId,
            ]);
            throw new \RuntimeException('Failed to create watchlist. Please try again.');
        }
    }

    /**
     * Update a watchlist.
     */
    public function updateWatchlist(Watchlist $watchlist, array $data): Watchlist
    {
        try {
            $watchlist->update($data);

            // Flush user watchlist cache
            $this->flushUserCache($watchlist->user_id);

            Log::info('Watchlist updated', [
                'watchlist_id' => $watchlist->id,
            ]);

            return $watchlist->fresh();
        } catch (\Exception $e) {
            Log::error('Failed to update watchlist', [
                'error' => $e->getMessage(),
                'watchlist_id' => $watchlist->id,
            ]);
            throw new \RuntimeException('Failed to update watchlist. Please try again.');
        }
    }

    /**
     * Delete a watchlist.
     */
    public function deleteWatchlist(Watchlist $watchlist): void
    {
        try {
            $userId = $watchlist->user_id;
            $watchlist->delete();

            // Flush user watchlist cache
            $this->flushUserCache($userId);

            Log::info('Watchlist deleted', [
                'watchlist_id' => $watchlist->id,
                'user_id' => $userId,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to delete watchlist', [
                'error' => $e->getMessage(),
                'watchlist_id' => $watchlist->id,
            ]);
            throw new \RuntimeException('Failed to delete watchlist. Please try again.');
        }
    }

    /**
     * Add an item to a watchlist.
     */
    public function addItem(Watchlist $watchlist, array $data): WatchlistItem
    {
        try {
            $symbolStr = strtoupper($data['symbol']);

            // 1. Resolve master data simbol (Terima metadata dari request jika ada)
            $symbol = $this->resolveSymbol(
                $symbolStr,
                $data['type'] ?? null,
                $data['name'] ?? null,
                $data['api_ticker'] ?? null
            );

            // 2. Cek duplikat — simbol sudah ada di watchlist ini?
            $exists = $watchlist->items()
                ->where('symbol_id', $symbol->id)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'symbol' => "Simbol {$symbolStr} sudah ada di watchlist ini.",
                ]);
            }

            // 3. Buat item watchlist dengan symbol_id
            $item = $watchlist->items()->create([
                'symbol_id' => $symbol->id,
                'notes' => $data['notes'] ?? null,
            ]);

            // Flush user watchlist cache
            $this->flushUserCache($watchlist->user_id);

            Log::info('Watchlist item added', [
                'item_id' => $item->id,
                'watchlist_id' => $watchlist->id,
                'symbol' => $symbolStr,
            ]);

            return $item->load('symbol');
        } catch (ValidationException $e) {
            throw $e; // Re-throw agar Inertia bisa menangkap sebagai form error
        } catch (\Exception $e) {
            Log::error('Failed to add watchlist item', [
                'error' => $e->getMessage(),
                'watchlist_id' => $watchlist->id,
            ]);
            throw new \RuntimeException('Failed to add item to watchlist. Please try again.');
        }
    }

    /**
     * Pastikan simbol terdaftar di tabel master dan memiliki metadata awal.
     */
    protected function resolveSymbol(string $symbolStr, ?string $type = null, ?string $name = null, ?string $apiTicker = null): Symbol
    {
        $symbol = Symbol::where('symbol', $symbolStr)->first();

        if (! $symbol) {
            // Tentukan kategori dan sumber menggunakan SymbolResolver
            $info = $this->symbolResolver->resolve($symbolStr);

            $symbol = Symbol::create([
                'symbol' => $symbolStr,
                'api_ticker' => $apiTicker ?? $info['api_ticker'],
                'name' => $name ?? $info['name'],
                'type' => $type ?? $info['type'],
                'source' => $info['source'],
                'source_logo' => $info['source_logo'],
                'is_active' => true,
            ]);
        }

        return $symbol;
    }

    /**
     * Helper untuk mendapatkan metadata simbol.
     * Didelegasikan ke SymbolResolver.
     */
    public function getSymbolMetadata(string $symbol): array
    {
        return $this->symbolResolver->resolve($symbol);
    }

    /**
     * Remove an item from a watchlist.
     */
    public function removeItem(WatchlistItem $item): void
    {
        try {
            $userId = $item->watchlist->user_id;
            $item->delete();

            // Flush user watchlist cache
            $this->flushUserCache($userId);

            Log::info('Watchlist item removed', [
                'item_id' => $item->id,
                'user_id' => $userId,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to remove watchlist item', [
                'error' => $e->getMessage(),
                'item_id' => $item->id,
            ]);
            throw new \RuntimeException('Failed to remove item from watchlist. Please try again.');
        }
    }

    /**
     * Move an item to a different watchlist.
     */
    public function moveItem(WatchlistItem $item, int $targetWatchlistId): WatchlistItem
    {
        try {
            $userId = $item->watchlist->user_id;

            // Ensure the target watchlist belongs to the same user
            $targetWatchlist = Watchlist::where('user_id', $userId)
                ->where('id', $targetWatchlistId)
                ->firstOrFail();

            $item->update([
                'watchlist_id' => $targetWatchlist->id,
            ]);

            // Flush user watchlist cache
            $this->flushUserCache($userId);

            Log::info('Watchlist item moved', [
                'item_id' => $item->id,
                'from_watchlist' => $item->getOriginal('watchlist_id'),
                'to_watchlist' => $targetWatchlist->id,
                'user_id' => $userId,
            ]);

            return $item->fresh('symbol');
        } catch (\Exception $e) {
            Log::error('Failed to move watchlist item', [
                'error' => $e->getMessage(),
                'item_id' => $item->id,
                'target_watchlist_id' => $targetWatchlistId,
            ]);
            throw new \RuntimeException('Failed to move item to the selected watchlist.');
        }
    }

    /**
     * Toggle item's pin status.
     */
    public function togglePin(WatchlistItem $item): WatchlistItem
    {
        try {
            $item->update([
                'is_pinned' => ! $item->is_pinned,
            ]);

            // Flush user watchlist cache
            $this->flushUserCache($item->watchlist->user_id);

            Log::info('Watchlist item pin toggled', [
                'item_id' => $item->id,
                'is_pinned' => $item->is_pinned,
                'user_id' => $item->watchlist->user_id,
            ]);

            return $item->fresh('symbol');
        } catch (\Exception $e) {
            Log::error('Failed to toggle pin for watchlist item', [
                'error' => $e->getMessage(),
                'item_id' => $item->id,
            ]);
            throw new \RuntimeException('Failed to toggle pin. Please try again.');
        }
    }

    /**
     * Get watchlists for a user.
     */
    public function getUserWatchlists(int $userId, ?int $portfolioId = null): Collection
    {
        $cacheKey = "user_{$userId}_watchlists";
        $cacheTag = self::CACHE_TAG_PREFIX.':'.$userId;

        try {
            $result = CacheHelper::remember($cacheKey, self::CACHE_DURATION, function () use ($userId) {
                return $this->baseWatchlistQuery($userId)->get();
            }, [$cacheTag]);

            // Guard: jika cache corrupt (e.g. __PHP_Incomplete_Class setelah cache lama)
            if (! ($result instanceof Collection)) {
                Log::warning('WatchlistService: corrupt cache detected, refreshing.', [
                    'user_id' => $userId,
                    'result_type' => is_object($result) ? get_class($result) : gettype($result),
                ]);

                // Hapus cache lama dan fetch langsung dari DB
                Cache::forget($cacheKey);

                $result = $this->baseWatchlistQuery($userId)->get();
            }

            return $this->enrichWithBrokerSpecs($result, $portfolioId);
        } catch (\Throwable $e) {
            Log::error('WatchlistService: failed to get watchlists, bypassing cache.', [
                'error' => $e->getMessage(),
                'user_id' => $userId,
            ]);

            // Fallback langsung ke DB tanpa cache
            $result = $this->baseWatchlistQuery($userId)->get();

            return $this->enrichWithBrokerSpecs($result, $portfolioId);
        }
    }

    private function baseWatchlistQuery(int $userId)
    {
        return Watchlist::with(['items' => function ($query) {
            $query->with('symbol')
                ->orderByDesc('is_pinned')
                ->orderByDesc('created_at')
                ->orderByDesc('id');
        }])
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    private function enrichWithBrokerSpecs(Collection $watchlists, ?int $portfolioId): Collection
    {
        $items = $watchlists
            ->flatMap(fn (Watchlist $watchlist) => $watchlist->items ?? collect())
            ->filter(fn ($item): bool => $item instanceof WatchlistItem);

        if (! $portfolioId || $items->isEmpty()) {
            $items->each(fn (WatchlistItem $item) => $this->setBrokerSpecResolution($item, null, 'missing'));

            return $watchlists;
        }

        $symbols = $items
            ->map(fn (WatchlistItem $item): string => strtoupper((string) ($item->symbol?->symbol ?? '')))
            ->filter()
            ->unique()
            ->values();

        $canonicals = $symbols
            ->map(fn (string $symbol): string => SymbolSpec::canonicalize($symbol))
            ->filter()
            ->unique()
            ->values();

        if ($symbols->isEmpty() && $canonicals->isEmpty()) {
            $items->each(fn (WatchlistItem $item) => $this->setBrokerSpecResolution($item, null, 'missing'));

            return $watchlists;
        }

        $specs = SymbolSpec::query()
            ->whereIn('portfolio_scope', [$portfolioId, 0])
            ->where(function ($query) use ($symbols, $canonicals) {
                $query->whereIn('symbol_key', $symbols);

                if ($canonicals->isNotEmpty()) {
                    $query->orWhereIn('canonical_symbol', $canonicals);
                }
            })
            ->orderByDesc('last_synced_at')
            ->get();

        $exactPortfolio = $this->specsKeyedBy($specs->where('portfolio_scope', $portfolioId), 'symbol_key');
        $exactGlobal = $this->specsKeyedBy($specs->where('portfolio_scope', 0), 'symbol_key');
        $canonicalPortfolio = $this->specsKeyedBy($specs->where('portfolio_scope', $portfolioId), 'canonical_symbol');
        $canonicalGlobal = $this->specsKeyedBy($specs->where('portfolio_scope', 0), 'canonical_symbol');

        $items->each(function (WatchlistItem $item) use ($exactPortfolio, $exactGlobal, $canonicalPortfolio, $canonicalGlobal): void {
            $symbol = strtoupper((string) ($item->symbol?->symbol ?? ''));
            $canonical = SymbolSpec::canonicalize($symbol);

            if ($exactPortfolio->has($symbol)) {
                $this->setBrokerSpecResolution($item, $exactPortfolio->get($symbol), 'exact_portfolio');

                return;
            }

            if ($exactGlobal->has($symbol)) {
                $this->setBrokerSpecResolution($item, $exactGlobal->get($symbol), 'exact_global');

                return;
            }

            if ($canonicalPortfolio->has($canonical)) {
                $this->setBrokerSpecResolution($item, $canonicalPortfolio->get($canonical), 'canonical_portfolio');

                return;
            }

            if ($canonicalGlobal->has($canonical)) {
                $this->setBrokerSpecResolution($item, $canonicalGlobal->get($canonical), 'canonical_global');

                return;
            }

            $this->setBrokerSpecResolution($item, null, 'missing');
        });

        return $watchlists;
    }

    private function setBrokerSpecResolution(WatchlistItem $item, ?SymbolSpec $spec, string $match): void
    {
        $item->setRelation('resolvedBrokerSpec', $spec);
        $item->setAttribute('broker_spec_match', $match);
    }

    private function specsKeyedBy(\Illuminate\Support\Collection $specs, string $column): \Illuminate\Support\Collection
    {
        return $specs
            ->filter(fn (SymbolSpec $spec): bool => filled($spec->{$column}))
            ->groupBy(fn (SymbolSpec $spec): string => strtoupper((string) $spec->{$column}))
            ->map(fn (\Illuminate\Support\Collection $group): SymbolSpec => $group->first());
    }

    /**
     * Flush user watchlist cache.
     */
    protected function flushUserCache(int $userId): void
    {
        $cacheKey = "user_{$userId}_watchlists";
        $cacheTag = self::CACHE_TAG_PREFIX.':'.$userId;

        // Flush via tag jika driver mendukung
        CacheHelper::flushTags([$cacheTag]);

        // Selalu juga forget cache key secara langsung sebagai safety net
        Cache::forget($cacheKey);
    }
}
