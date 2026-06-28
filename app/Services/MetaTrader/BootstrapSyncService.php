<?php

namespace App\Services\MetaTrader;

use App\Enums\TradeStatus;
use App\Helpers\CacheHelper;
use App\Models\BalanceLedgerEntry;
use App\Models\Mt5RawEvent;
use App\Models\Mt5StagedDeal;
use App\Models\Mt5SyncSession;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Services\AnalyticsService;
use App\Services\BalanceMutationService;
use App\Services\CalendarService;
use App\Services\TimeMetricsService;
use App\Services\TimezoneService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BootstrapSyncService
{
    public function __construct(
        private readonly AccountSyncService $accountSync,
        private readonly PositionSyncService $positionSync,
        private readonly BalanceMutationService $balanceMutation,
        private readonly TimezoneService $timezoneService,
        private readonly PendingOrderSyncService $pendingOrderSync,
    ) {}

    public function process(Mt5RawEvent $rawEvent): void
    {
        $data = $rawEvent->payload ?? [];
        $portfolio = Portfolio::findOrFail($rawEvent->portfolio_id);
        $accountLogin = $this->accountLogin($data);
        $server = $this->server($data);

        DB::transaction(function () use ($rawEvent, $data, $portfolio, $accountLogin, $server): void {
            $portfolio = Portfolio::whereKey($portfolio->id)->lockForUpdate()->firstOrFail();
            $session = $this->resolveSession($portfolio, $data, $accountLogin, $server);
            $rawCurrency = Mt5MoneyNormalizer::rawCurrencyFromPayload($data, $portfolio->currency);

            $this->markPortfolioSyncStatus($portfolio, 'bootstrap_running');
            $this->updatePortfolioIdentity($portfolio, $accountLogin, $server);

            if ($this->hasAccountSnapshot($data)) {
                $this->accountSync->sync($portfolio, $data);
            }

            if (! empty($data['positions'])) {
                $this->positionSync->sync($portfolio, $data['positions'], $rawCurrency);
            }

            if (isset($data['orders'])) {
                $this->pendingOrderSync->sync($portfolio, $data['orders']);
            }

            $this->processHistoryDeals($portfolio, $session, $data['history'] ?? $data['deals'] ?? [], $rawCurrency);

            $isLast = (bool) ($data['is_last'] ?? false);

            $session->forceFill([
                'status' => $isLast ? 'completed' : 'running',
                'completed_at' => $isLast ? now() : null,
                'last_error' => null,
            ])->save();

            if ($isLast) {
                $this->markPortfolioSyncStatus($portfolio, 'active');
                $this->balanceMutation->heal($portfolio->id);
            }
            $rawEvent->update(['processed_at' => now()]);
        }, 5);

        // Clear dashboard summary and portfolio cache
        CacheHelper::flushTags(
            ['user_portfolio:'.$portfolio->user_id],
            [
                "dashboard_summary:{$portfolio->user_id}",
                "dashboard_summary:{$portfolio->user_id}:default",
                "dashboard_summary:{$portfolio->user_id}:{$portfolio->id}",
            ]
        );

        // Clear analytics, time metrics, and calendar caches
        app(AnalyticsService::class)->clearCache($portfolio->user_id, $portfolio->id);
        app(TimeMetricsService::class)->clearCache($portfolio->user_id, $portfolio->id);
        app(CalendarService::class)->clearCache($portfolio->user_id, $portfolio->id);
    }

    private function resolveSession(Portfolio $portfolio, array $data, ?string $accountLogin, ?string $server): Mt5SyncSession
    {
        $externalSessionId = (string) ($data['session_id'] ?? '');
        $batchNumber = (int) ($data['batch_number'] ?? $data['batch'] ?? 1);
        $totalBatches = (int) ($data['total_batches'] ?? 0) ?: null;

        $query = Mt5SyncSession::query()
            ->where('portfolio_id', $portfolio->id)
            ->where('mode', 'bootstrap');

        $session = $externalSessionId !== ''
            ? (clone $query)->where('external_session_id', $externalSessionId)->first()
            : null;

        if (! $session) {
            $session = Mt5SyncSession::create([
                'portfolio_id' => $portfolio->id,
                'external_session_id' => $externalSessionId ?: null,
                'account_login' => $accountLogin,
                'server' => $server,
                'mode' => 'bootstrap',
                'status' => 'pending',
                'metadata' => [],
            ]);
        }

        $metadata = $session->metadata ?? [];
        $metadata['last_cursor'] = $data['cursor'] ?? null;
        $metadata['last_deal_range'] = $data['deal_range'] ?? null;
        $metadata['last_batch_deals'] = count($data['history'] ?? $data['deals'] ?? []);

        $session->forceFill([
            'account_login' => $session->account_login ?: $accountLogin,
            'server' => $session->server ?: $server,
            'status' => 'running',
            'started_at' => $session->started_at ?: now(),
            'last_batch_number' => max((int) ($session->last_batch_number ?? 0), $batchNumber),
            'total_batches' => $totalBatches ?? $session->total_batches,
            'metadata' => $metadata,
        ])->save();

        return $session;
    }

    /**
     * @param  array<int, array<string, mixed>>  $history
     */
    private function processHistoryDeals(Portfolio $portfolio, Mt5SyncSession $session, array $history, ?string $accountCurrency): void
    {
        $brokerOffset = $portfolio->broker_timezone ?? 0;
        $brokerTransactionRows = [];

        // ── Pass 1: Classify and group all deals by position_id ──────────────
        /** @var array<string, array<string, mixed>> */
        $entryMap = [];       // position_id → first opening deal
        /** @var array<string, array<int, array<string, mixed>>> */
        $closeGroups = [];    // position_id → [closing deals...]

        foreach ($history as $deal) {
            $class = HistoryDealProcessor::classify($deal);
            $positionId = (string) ($deal['position_id'] ?? '');
            $dealTicket = (string) ($deal['ticket'] ?? '');
            $dealTime = $this->timezoneService->getWibTimeFromBrokerTime(
                (int) ($deal['time'] ?? time()),
                $brokerOffset
            );

            switch ($class) {
                case HistoryDealProcessor::CLASS_BALANCE:
                    if ($dealTicket) {
                        $brokerTransactionRows[] = HistoryDealProcessor::toBrokerTransactionRow($deal, $portfolio->id, $dealTime, $accountCurrency);
                        $this->recordCashflowLedger($portfolio, $deal, $dealTime, $accountCurrency);
                    }
                    break;

                case HistoryDealProcessor::CLASS_TRADE_OPEN:
                    $this->stageOpeningDeal($portfolio, $session, $deal, $dealTime);
                    if ($positionId !== '') {
                        $entryMap[$positionId] ??= $deal;
                    }
                    break;

                case HistoryDealProcessor::CLASS_TRADE_CLOSE:
                    if ($dealTicket === '') {
                        break;
                    }
                    if ($positionId !== '') {
                        $closeGroups[$positionId][] = $deal;
                    } else {
                        $closeGroups[$dealTicket][] = $deal;
                    }
                    break;
            }
        }

        // ── Pass 2: Process each position group ──────────────────────────────
        foreach ($closeGroups as $positionId => $closingDeals) {
            $positionId = (string) $positionId;

            // Check if the last closing deal is already recorded (idempotency)
            $lastTicket = (string) ($closingDeals[count($closingDeals) - 1]['ticket'] ?? '');
            if ($lastTicket !== '' && $this->dealAlreadyRecorded($portfolio->id, $lastTicket)) {
                continue;
            }

            // Aggregate all closing deals for this position
            $agg = HistoryDealProcessor::aggregateClosingDeals($closingDeals, $accountCurrency);
            $entryDeal = $entryMap[$positionId] ?? $this->findStagedEntryDeal($portfolio->id, $positionId);

            $closedAt = $this->timezoneService->getWibTimeFromBrokerTime(
                $agg['closedAt'],
                $brokerOffset
            );

            // ── Case A: Close an existing open trade ─────────────────────────
            $openTrade = $this->findOpenTrade($portfolio, $positionId);

            if ($openTrade) {
                $openTrade->update([
                    'status' => TradeStatus::CLOSED,
                    'exit_price' => $agg['exitPrice'],
                    'profit_loss' => $agg['netPnl'],
                    'swap' => $agg['swap'],
                    'commission' => $agg['commission'],
                    'closed_at' => $closedAt,
                    'mt5_deal_ticket' => $agg['lastDealTicket'],
                ]);

                continue;
            }

            // ── Case B: Insert cold-start closed trade ───────────────────────
            $this->insertClosedTrade(
                $portfolio, $closingDeals[0], $positionId, $closedAt, $agg, $entryDeal
            );
        }

        if (! empty($brokerTransactionRows)) {
            DB::table('broker_transactions')->insertOrIgnore($brokerTransactionRows);
        }
    }

    /**
     * @param  array{netPnl: float, swap: float, commission: float, exitPrice: float, closedAt: int, lastDealTicket: string, volume: float}  $agg
     * @param  array<string, mixed>|null  $entryDeal
     */
    private function insertClosedTrade(
        Portfolio $portfolio,
        array $representativeDeal,
        string $positionId,
        Carbon $closedAt,
        array $agg,
        ?array $entryDeal,
    ): void {
        $row = HistoryDealProcessor::buildPositionRow(
            portfolio: $portfolio,
            closingDeal: $representativeDeal,
            positionId: $positionId,
            lastDealTicket: $agg['lastDealTicket'],
            closedAt: $closedAt,
            exitPrice: $agg['exitPrice'],
            netPnl: $agg['netPnl'],
            swap: $agg['swap'],
            commission: $agg['commission'],
            volume: $agg['volume'],
            entryDeal: $entryDeal,
        );

        try {
            unset($row['created_at'], $row['updated_at']);
            Trade::create($row);
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), 'UNIQUE constraint') || $e->getCode() === '23000') {
                Log::debug('BootstrapSyncService: duplicate trade skipped', [
                    'portfolio_id' => $portfolio->id,
                    'position_id' => $positionId,
                ]);

                return;
            }

            throw $e;
        }
    }

    private function stageOpeningDeal(Portfolio $portfolio, Mt5SyncSession $session, array $deal, Carbon $dealTime): void
    {
        $positionId = (string) ($deal['position_id'] ?? '');
        $dealTicket = (string) ($deal['ticket'] ?? '');

        if ($positionId === '' || $dealTicket === '') {
            return;
        }

        Mt5StagedDeal::updateOrCreate(
            [
                'portfolio_id' => $portfolio->id,
                'position_id' => $positionId,
                'deal_ticket' => $dealTicket,
            ],
            [
                'mt5_sync_session_id' => $session->id,
                'account_login' => $session->account_login,
                'server' => $session->server,
                'entry' => strtolower($deal['entry'] ?? 'in'),
                'deal_time' => $dealTime,
                'payload' => $deal,
            ]
        );
    }

    private function findStagedEntryDeal(int $portfolioId, string $positionId): ?array
    {
        if ($positionId === '') {
            return null;
        }

        $staged = Mt5StagedDeal::query()
            ->where('portfolio_id', $portfolioId)
            ->where('position_id', $positionId)
            ->oldest('deal_time')
            ->first();

        return $staged?->payload;
    }

    private function findOpenTrade(Portfolio $portfolio, string $positionId): ?Trade
    {
        if ($positionId === '') {
            return null;
        }

        return Trade::where('portfolio_id', $portfolio->id)
            ->where('external_id', $positionId)
            ->where('status', TradeStatus::OPEN)
            ->first();
    }

    private function recordCashflowLedger(Portfolio $portfolio, array $deal, Carbon $dealTime, ?string $accountCurrency): void
    {
        if (! Schema::hasTable('balance_ledger_entries')) {
            return;
        }

        $amount = Mt5MoneyNormalizer::normalize($deal['profit'] ?? 0, $accountCurrency);

        if ($amount == 0.0) {
            return;
        }

        BalanceLedgerEntry::firstOrCreate(
            [
                'portfolio_id' => $portfolio->id,
                'source' => 'mt5',
                'note' => 'MT5 cash-flow deal '.(string) ($deal['ticket'] ?? ''),
            ],
            [
                'user_id' => $portfolio->user_id,
                'delta' => $amount,
                'balance_before' => null,
                'balance_after' => null,
                'warning' => null,
                'occurred_at' => $dealTime,
            ]
        );
    }

    private function dealAlreadyRecorded(int $portfolioId, string $dealTicket): bool
    {
        return DB::table('trades')
            ->where('portfolio_id', $portfolioId)
            ->where('mt5_deal_ticket', $dealTicket)
            ->exists();
    }

    private function markPortfolioSyncStatus(Portfolio $portfolio, string $status): void
    {
        if (! Schema::hasColumn('portfolios', 'mt5_sync_status')) {
            return;
        }

        DB::table('portfolios')->where('id', $portfolio->id)->update([
            'mt5_sync_status' => $status,
            'connection_status' => $status === 'active' ? 'connected' : $status,
            'last_sync_at' => now(),
        ]);
    }

    private function updatePortfolioIdentity(Portfolio $portfolio, ?string $accountLogin, ?string $server): void
    {
        $updates = [
            'connection_type' => 'broker',
            'broker_platform' => 'mt5',
        ];

        if ($accountLogin) {
            $updates['meta_api_account_id'] = $accountLogin;
        }

        if ($server) {
            $updates['broker_server'] = $server;
        }

        DB::table('portfolios')->where('id', $portfolio->id)->update($updates);
    }

    private function hasAccountSnapshot(array $data): bool
    {
        return isset($data['account']) || isset($data['balance']);
    }

    private function accountLogin(array $data): ?string
    {
        return data_get($data, 'account.login')
            ?? data_get($data, 'account.number')
            ?? data_get($data, 'login')
            ?? data_get($data, 'account_login')
            ?? data_get($data, 'account_number');
    }

    private function server(array $data): ?string
    {
        return data_get($data, 'account.server')
            ?? data_get($data, 'server')
            ?? data_get($data, 'broker_server');
    }
}
