<?php

namespace App\Jobs;

use App\Enums\TradeType;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Services\BalanceMutationService;
use App\Services\MetaApiService;
use App\Services\TimezoneService;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * SyncBrokerTradesJob
 *
 * @deprecated Use MetaTraderWebhookController + SyncMT5DataJob for centralized sync.
 *   This job is disabled by default. Set ENABLE_LEGACY_METAAPI=true in .env to re-enable.
 */
class SyncBrokerTradesJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct() {}

    /**
     * Execute the job.
     */
    public function handle(MetaApiService $api, BalanceMutationService $balanceMutation, TimezoneService $timezoneService): void
    {
        // Legacy MetaApi sync path is disabled by default.
        // Set ENABLE_LEGACY_METAAPI=true in .env to re-enable during migration.
        if (! config('app.enable_legacy_metaapi', false)) {
            Log::warning('SyncBrokerTradesJob: skipped — legacy MetaApi path is disabled. '
                .'Set ENABLE_LEGACY_METAAPI=true to re-enable.');

            return;
        }
        $portfolios = Portfolio::where('connection_type', 'broker')
            ->whereNotNull('meta_api_account_id')
            ->get();

        foreach ($portfolios as $portfolio) {
            /** @var Portfolio $portfolio */
            $this->syncPortfolio($api, $balanceMutation, $portfolio, $timezoneService);
        }
    }

    protected function syncPortfolio(MetaApiService $api, BalanceMutationService $balanceMutation, Portfolio $portfolio, TimezoneService $timezoneService): void
    {
        try {
            $accountId = $portfolio->meta_api_account_id;

            // 1. Sync Account Info (Balance) — via BalanceMutationService (tidak bypass audit trail)
            $accountInfo = $api->getAccountInformation($accountId);
            if ($accountInfo) {
                $balanceMutation->overwriteFromBroker($portfolio->id, (float) ($accountInfo['balance'] ?? $portfolio->balance));
                $portfolio->update([
                    'connection_status' => 'connected',
                    'last_sync_at' => now(),
                    ...($this->supportsLastSyncError() ? ['last_sync_error' => null] : []),
                ]);
            }

            // 2. Sync Open Positions via bulk upsert (replaces N×updateOrCreate)
            $positions = $api->getPositions($accountId);

            if (! empty($positions)) {
                $now = now();
                $upsertRows = [];

                foreach ($positions as $pos) {
                    $upsertRows[] = [
                        'portfolio_id' => $portfolio->id,
                        'external_id' => $pos['id'],
                        'user_id' => $portfolio->user_id,
                        'symbol' => $pos['symbol'],
                        'type' => strtolower($pos['type']) === 'position_type_buy'
                            ? TradeType::BUY->value
                            : TradeType::SELL->value,
                        'volume' => $pos['volume'],
                        'entry_price' => $pos['openPrice'],
                        'profit_loss' => $pos['profit'],
                        'status' => 'open',
                        'opened_at' => $timezoneService->convertToWibForDb(Carbon::parse($pos['time'])),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                Trade::upsert(
                    $upsertRows,
                    ['portfolio_id', 'external_id'],
                    ['user_id', 'symbol', 'type', 'volume', 'entry_price', 'profit_loss', 'status', 'opened_at', 'updated_at']
                );
            }

            // 3. Mark closed trades — O(1) lookup via flipped array, single bulk UPDATE
            // Trades that were open in DB but are no longer in MT5 positions list are closed.
            $activeExternalIds = collect($positions)->pluck('id')->flip()->toArray();

            $portfolio->trades()
                ->where('status', 'open')
                ->whereNotNull('external_id')
                ->whereNotIn('external_id', array_keys($activeExternalIds))
                ->update([
                    'status' => 'closed',
                    'closed_at' => $timezoneService->nowWibForDb(),
                ]);

        } catch (\Exception $e) {
            Log::error('Portfolio Sync Failed', [
                'portfolio_id' => $portfolio->id,
                'error' => $e->getMessage(),
            ]);
            $portfolio->update([
                'connection_status' => 'error',
                ...($this->supportsLastSyncError() ? ['last_sync_error' => $e->getMessage()] : []),
            ]);
        }
    }

    private function supportsLastSyncError(): bool
    {
        return Schema::hasColumn('portfolios', 'last_sync_error');
    }
}
