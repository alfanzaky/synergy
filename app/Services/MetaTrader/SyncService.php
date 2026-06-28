<?php

namespace App\Services\MetaTrader;

use App\Helpers\CacheHelper;
use App\Models\Portfolio;
use App\Services\AnalyticsService;
use App\Services\CalendarService;
use App\Services\TimeMetricsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncService
{
    public function __construct(
        private readonly AccountSyncService $accountSync,
        private readonly PositionSyncService $positionSync,
        private readonly HistorySyncService $historySync,
        private readonly PendingOrderSyncService $pendingOrderSync,
    ) {}

    public function sync(Portfolio $portfolio, array $data): void
    {
        DB::transaction(function () use ($portfolio, $data) {
            $portfolio = Portfolio::where('id', $portfolio->id)->lockForUpdate()->firstOrFail();
            $rawCurrency = Mt5MoneyNormalizer::rawCurrencyFromPayload($data, $portfolio->currency);

            $this->accountSync->sync($portfolio, $data);

            $activeExternalIds = $this->positionSync->sync(
                $portfolio,
                $data['positions'] ?? [],
                $rawCurrency
            );

            $this->pendingOrderSync->sync(
                $portfolio,
                $data['orders'] ?? []
            );

            $this->historySync->sync(
                $portfolio,
                $data['history'] ?? [],
                $activeExternalIds,
                $rawCurrency
            );

            $this->updateLiveDealCursor($portfolio, $data['history'] ?? $data['deals'] ?? []);

            DB::afterCommit(function () use ($portfolio, $data) {
                $this->accountSync->broadcast($portfolio, $data);
                $this->positionSync->broadcast($portfolio, $data);
                $this->pendingOrderSync->broadcast($portfolio, $data);
            });

        }, 5);

        CacheHelper::flushTags(
            ['user_portfolio:'.$portfolio->user_id],
            [
                "dashboard_summary:{$portfolio->user_id}",
                "dashboard_summary:{$portfolio->user_id}:default",
                "dashboard_summary:{$portfolio->user_id}:{$portfolio->id}",
            ]
        );

        app(AnalyticsService::class)->clearCache($portfolio->user_id, $portfolio->id);
        app(TimeMetricsService::class)->clearCache($portfolio->user_id, $portfolio->id);
        app(CalendarService::class)->clearCache($portfolio->user_id, $portfolio->id);
    }

    private function updateLiveDealCursor(Portfolio $portfolio, array $history): void
    {
        if (empty($history) || ! Schema::hasColumn('portfolios', 'last_synced_deal_ticket')) {
            return;
        }

        $latestDeal = collect($history)
            ->filter(fn (array $deal) => filled($deal['ticket'] ?? null))
            ->sortBy(fn (array $deal) => (int) ($deal['time'] ?? 0))
            ->last();

        if (! $latestDeal) {
            return;
        }

        DB::table('portfolios')->where('id', $portfolio->id)->update([
            'last_synced_deal_ticket' => (string) $latestDeal['ticket'],
            'last_synced_deal_time' => isset($latestDeal['time'])
                ? Carbon::createFromTimestampUTC((int) $latestDeal['time'])
                : null,
        ]);
    }
}
