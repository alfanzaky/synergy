<?php

namespace App\Listeners;

use App\Events\TradeUpdated;
use App\Services\AnalyticsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * InvalidateTradeAnalyticsCache
 *
 * Invalidates analytics caches when a trade is created, updated, or deleted.
 *
 * This listener does NOT mutate balance. All balance mutations are handled by
 * BalanceMutationService via the service layer or scheduled heal command.
 *
 * Runs asynchronously on the 'balance' queue, after the DB transaction commits.
 */
class InvalidateTradeAnalyticsCache implements ShouldQueue
{
    use InteractsWithQueue;

    /** Dedicated queue so cache invalidation does not block default trade operations. */
    public string $queue = 'balance';

    /** Retry up to 3 times on transient failures. */
    public int $tries = 3;

    /** Only run after the transaction that fired TradeUpdated has committed. */
    public bool $afterCommit = true;

    public function __construct(
        private readonly AnalyticsService $analyticsService,
    ) {}

    /**
     * Invalidate analytics cache for the user who owns the trade.
     */
    public function handle(TradeUpdated $event): void
    {
        $trade = $event->trade;

        try {
            $this->analyticsService->clearCache($trade->user_id);

            Log::debug('InvalidateTradeAnalyticsCache: cache di-invalidate', [
                'trade_id' => $trade->id,
                'user_id' => $trade->user_id,
                'action' => $event->action,
            ]);
        } catch (\Exception $e) {
            Log::error('InvalidateTradeAnalyticsCache: gagal invalidate cache', [
                'error' => $e->getMessage(),
                'trade_id' => $trade->id,
            ]);

            throw $e;
        }
    }
}
