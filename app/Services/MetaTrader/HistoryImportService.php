<?php

namespace App\Services\MetaTrader;

use App\Enums\TradeStatus;
use App\Helpers\CacheHelper;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Services\AnalyticsService;
use App\Services\BalanceMutationService;
use App\Services\CalendarService;
use App\Services\TimeMetricsService;
use App\Services\TimezoneService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * HistoryImportService
 *
 * Domain service for bulk MT5 history import via the HistoryImport.mq5 script.
 * Called by HistoryImportController (webhook endpoint).
 *
 * Differences from HistorySyncService (live webhook sync):
 *  - Processes only the `history` array (no positions/account sync)
 *  - Designed for high throughput: pre-loads idempotency sets in memory
 *  - Runs heal() + cache flush after the final batch
 *  - Raises OverflowException instead of silently capping at 500
 *
 * Deal classification and row building is delegated to HistoryDealProcessor.
 * This service owns the orchestration:
 *
 *  - Pass 1: Classify and group deals by position_id
 *    (opening deals → entryMap, closing deals → closeGroups, balance → balanceDeals)
 *  - Pass 2: For each position group, aggregate all closing deals and build
 *    exactly one trade row per MT5 position.
 *
 * This ensures partial closes (multiple entry=out deals for the same position_id)
 * produce a single trade row with aggregated profit_loss, swap, commission.
 */
class HistoryImportService
{
    /** Maximum deal count accepted per batch (security cap). */
    public const MAX_DEALS_PER_BATCH = 500;

    public function __construct(
        private readonly BalanceMutationService $balanceMutation,
        private readonly TimezoneService $timezoneService,
    ) {}

    /**
     * Import one batch of history deals for a portfolio.
     *
     * @param  array<int, array<string, mixed>>  $history
     * @return array{0: int, 1: int} [$imported, $skipped]
     *
     * @throws \OverflowException When deal count exceeds MAX_DEALS_PER_BATCH
     */
    public function import(Portfolio $portfolio, array $history, int $batchNum, int $totalBatches): array
    {
        if (count($history) > self::MAX_DEALS_PER_BATCH) {
            Log::warning('HistoryImportService: Batch terlalu besar', [
                'portfolio_id' => $portfolio->id,
                'count' => count($history),
            ]);

            throw new \OverflowException(
                'Batch terlalu besar. Maksimum '.self::MAX_DEALS_PER_BATCH.' deal per request.'
            );
        }

        Log::info("HistoryImportService: Memproses batch {$batchNum}/{$totalBatches}", [
            'portfolio_id' => $portfolio->id,
            'deals_count' => count($history),
        ]);

        [$imported, $skipped] = $this->processHistoryBatch($portfolio, $history);

        // After the final batch: heal balance and flush cache.
        // Heal is required because DB::table()->insert() bypasses Eloquent observers.
        if ($batchNum >= $totalBatches) {
            $this->balanceMutation->heal($portfolio->id);

            CacheHelper::flushTags(
                ['user_portfolio:'.$portfolio->user_id],
                ["dashboard_summary:{$portfolio->user_id}"]
            );

            // Clear analytics, time metrics, and calendar caches
            app(AnalyticsService::class)->clearCache($portfolio->user_id, $portfolio->id);
            app(TimeMetricsService::class)->clearCache($portfolio->user_id, $portfolio->id);
            app(CalendarService::class)->clearCache($portfolio->user_id, $portfolio->id);

            Log::info("HistoryImportService: Import selesai untuk portfolio {$portfolio->id}", [
                'total_imported' => $imported,
                'total_skipped' => $skipped,
            ]);
        }

        return [$imported, $skipped];
    }

    /**
     * Process one batch of history deals.
     *
     * Strategy: group-then-build
     *  - Pass 1: Classify every deal and group by position_id
     *  - Pass 2: For each position, aggregate all closing deals into one trade row
     *
     * This handles partial closes correctly: multiple entry=out deals for the
     * same position_id are aggregated into a single trade row.
     *
     * @param  array<int, array<string, mixed>>  $history
     * @return array{0: int, 1: int} [$imported_count, $skipped_count]
     */
    private function processHistoryBatch(Portfolio $portfolio, array $history): array
    {
        $imported = 0;
        $skipped = 0;
        $brokerOffset = $portfolio->broker_timezone ?? 0;

        // ── Pass 1: Classify and group all deals by position_id ──────────────
        /** @var array<string, array<string, mixed>> */
        $entryMap = [];       // position_id → first opening deal
        /** @var array<string, array<int, array<string, mixed>>> */
        $closeGroups = [];    // position_id → [closing deals...]
        $balanceDeals = [];

        foreach ($history as $deal) {
            $class = HistoryDealProcessor::classify($deal);
            $positionId = (string) ($deal['position_id'] ?? '');

            switch ($class) {
                case HistoryDealProcessor::CLASS_BALANCE:
                    $balanceDeals[] = $deal;
                    break;

                case HistoryDealProcessor::CLASS_TRADE_OPEN:
                    if ($positionId !== '') {
                        // Keep the first opening deal per position
                        $entryMap[$positionId] ??= $deal;
                    }
                    $skipped++;
                    break;

                case HistoryDealProcessor::CLASS_TRADE_CLOSE:
                    if ($positionId !== '') {
                        $closeGroups[$positionId][] = $deal;
                    } else {
                        // Closing deal without position_id — use deal ticket as position key
                        $ticket = (string) ($deal['ticket'] ?? '');
                        if ($ticket !== '') {
                            $closeGroups[$ticket][] = $deal;
                        }
                    }
                    break;

                default:
                    $skipped++;
                    break;
            }
        }

        // ── Pre-load idempotency: existing position IDs and tickets already in DB ────────
        $existingPositionIds = Trade::where('portfolio_id', $portfolio->id)
            ->whereNotNull('external_id')
            ->pluck('external_id')
            ->flip()
            ->toArray();

        $existingTickets = Trade::where('portfolio_id', $portfolio->id)
            ->whereNotNull('mt5_deal_ticket')
            ->pluck('mt5_deal_ticket')
            ->flip()
            ->toArray();

        // ── Pre-load open trades keyed by external_id for Case A close ───────
        $openTradesByExternalId = Trade::where('portfolio_id', $portfolio->id)
            ->where('status', TradeStatus::OPEN)
            ->whereNotNull('external_id')
            ->get()
            ->keyBy('external_id');

        // ── Pass 2: Process each position group ──────────────────────────────
        foreach ($closeGroups as $positionId => $closingDeals) {
            $positionId = (string) $positionId;

            // Aggregate all closing deals for this position
            $agg = HistoryDealProcessor::aggregateClosingDeals($closingDeals);
            $entryDeal = $entryMap[$positionId] ?? null;

            $closedAt = $this->timezoneService->getWibTimeFromBrokerTime(
                $agg['closedAt'],
                $brokerOffset
            );

            // ── Case A: Close an existing open trade ─────────────────────────
            if (isset($openTradesByExternalId[$positionId])) {
                $openTrade = $openTradesByExternalId[$positionId];
                $openTrade->update([
                    'status' => TradeStatus::CLOSED,
                    'exit_price' => $agg['exitPrice'],
                    'profit_loss' => $agg['netPnl'],
                    'swap' => $agg['swap'],
                    'commission' => $agg['commission'],
                    'closed_at' => $closedAt,
                    'mt5_deal_ticket' => $agg['lastDealTicket'],
                ]);
                // Remove from in-memory map so it cannot be matched again
                unset($openTradesByExternalId[$positionId]);
                $imported++;

                continue;
            }

            // ── Idempotency: skip if position or ticket already exists in DB ──
            if (isset($existingPositionIds[$positionId]) || isset($existingTickets[$agg['lastDealTicket']])) {
                $skipped++;

                continue;
            }

            // ── Case B: Insert cold-start closed trade ───────────────────────
            // Use first closing deal as the representative for symbol/sl/tp
            $representativeDeal = $closingDeals[0];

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
                DB::table('trades')->insert($row);
                $existingPositionIds[$positionId] = true;
                $imported++;
            } catch (QueryException $e) {
                // Unique constraint violation → already exists (race condition)
                if (str_contains($e->getMessage(), 'Unique constraint') ||
                    str_contains($e->getMessage(), 'UNIQUE constraint') ||
                    $e->getCode() === '23000') {
                    $skipped++;

                    continue;
                }
                throw $e;
            }
        }

        // ── Batch insert broker transactions ─────────────────────────────────
        // insertOrIgnore() handles duplicates on broker_transactions.external_id.
        if (! empty($balanceDeals)) {
            $brokerTransactionRows = [];
            foreach ($balanceDeals as $deal) {
                $dealTicket = (string) ($deal['ticket'] ?? '');
                if ($dealTicket) {
                    $dealTime = $this->timezoneService->getWibTimeFromBrokerTime(
                        (int) ($deal['time'] ?? time()),
                        $brokerOffset
                    );
                    $brokerTransactionRows[] = HistoryDealProcessor::toBrokerTransactionRow(
                        $deal, $portfolio->id, $dealTime
                    );
                }
            }
            if (! empty($brokerTransactionRows)) {
                $insertedCount = DB::table('broker_transactions')->insertOrIgnore($brokerTransactionRows);
                $imported += $insertedCount;
            }
        }

        return [$imported, $skipped];
    }
}
