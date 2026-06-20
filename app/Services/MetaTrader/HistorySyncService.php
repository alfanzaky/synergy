<?php

namespace App\Services\MetaTrader;

use App\Models\Portfolio;
use App\Models\Trade;
use App\Services\TimezoneService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * HistorySyncService - Handles History Deals and Broker Transactions.
 *
 * For live (incremental) sync, deals arrive one at a time. Partial closes
 * are handled by accumulating PnL onto an existing trade for the same position:
 *
 *  1st closing deal: creates closed trade (Case A close or Case B cold-start)
 *  2nd+ closing deal: finds the existing closed trade by external_id=positionId
 *     and ADDS the new deal's profit/swap/commission onto it.
 *
 * For bulk import, use HistoryImportService which groups all deals upfront.
 */
class HistorySyncService
{
    public function __construct(
        private readonly TimezoneService $timezoneService,
    ) {}

    /**
     * Process MT5 history deals to record closed trades and balance mutations.
     *
     * @param  array<int, array<string, mixed>>  $history
     * @param  string[]  $activeExternalIds  Tickets of positions still open in MT5
     */
    public function sync(Portfolio $portfolio, array $history, array $activeExternalIds): void
    {
        // Safety cap: process only the 500 most recent deals
        if (count($history) > 500) {
            $history = array_slice($history, -500);
        }

        $brokerOffset = $portfolio->broker_timezone ?? 0;

        // ── Pass 1: Build entry-deal map (position_id → opening deal) ────────
        // Used to populate entry_price, opened_at, and trade type for closes.
        $entryMap = [];
        foreach ($history as $deal) {
            if (HistoryDealProcessor::classify($deal) === HistoryDealProcessor::CLASS_TRADE_OPEN) {
                $positionId = (string) ($deal['position_id'] ?? '');
                if ($positionId) {
                    $entryMap[$positionId] = $deal;
                }
            }
        }

        $brokerTransactionRows = [];

        // ── Pass 2: Process closing deals and balance mutations ───────────────
        foreach ($history as $deal) {
            $class = HistoryDealProcessor::classify($deal);
            $dealTicket = (string) ($deal['ticket'] ?? '');
            $positionId = (string) ($deal['position_id'] ?? '');
            $dealTime = $this->timezoneService->getWibTimeFromBrokerTime(
                (int) ($deal['time'] ?? time()),
                $brokerOffset
            );

            // Deposit / Withdrawal
            if ($class === HistoryDealProcessor::CLASS_BALANCE) {
                if ($dealTicket) {
                    $brokerTransactionRows[] = HistoryDealProcessor::toBrokerTransactionRow(
                        $deal, $portfolio->id, $dealTime
                    );
                }

                continue;
            }

            // Skip unknowns and entry (opening) deals
            if ($class !== HistoryDealProcessor::CLASS_TRADE_CLOSE) {
                continue;
            }

            // Skip if position is still open in MT5
            if ($positionId && in_array($positionId, $activeExternalIds, true)) {
                continue;
            }

            // Idempotency: skip if deal ticket already recorded
            if ($dealTicket && $this->dealAlreadyRecorded($portfolio->id, $dealTicket)) {
                continue;
            }

            $fields = HistoryDealProcessor::extractDealFields($deal);
            $entryDeal = $entryMap[$positionId] ?? null;

            // Case A: Open trade exists in DB → close it with this deal's PnL
            $openTrade = $positionId
                ? Trade::where('portfolio_id', $portfolio->id)
                    ->where('external_id', $positionId)
                    ->where('status', 'open')
                    ->first()
                : null;

            if ($openTrade) {
                $openTrade->update([
                    'status' => 'closed',
                    'exit_price' => $fields['exitPrice'],
                    'profit_loss' => $fields['netPnl'],
                    'swap' => $fields['swap'],
                    'commission' => $fields['commission'],
                    'closed_at' => $dealTime,
                    'mt5_deal_ticket' => $dealTicket,
                ]);

                Log::info('HistorySyncService: Closed existing open trade', [
                    'trade_id' => $openTrade->id,
                    'portfolio_id' => $portfolio->id,
                    'position_id' => $positionId,
                    'net_pnl' => $fields['netPnl'],
                ]);

                continue;
            }

            // Case B-2: Partial close — already-closed trade exists for this position.
            // Accumulate the new deal's PnL onto the existing closed trade row.
            if ($positionId) {
                $existingClosedTrade = Trade::where('portfolio_id', $portfolio->id)
                    ->where('external_id', $positionId)
                    ->where('status', 'closed')
                    ->first();

                if ($existingClosedTrade) {
                    $existingClosedTrade->update([
                        'profit_loss' => (float) $existingClosedTrade->profit_loss + $fields['netPnl'],
                        'swap' => (float) $existingClosedTrade->swap + $fields['swap'],
                        'commission' => (float) $existingClosedTrade->commission + $fields['commission'],
                        'exit_price' => $fields['exitPrice'],  // latest close price
                        'closed_at' => $dealTime,               // latest close time
                        'mt5_deal_ticket' => $dealTicket,        // latest deal ticket
                    ]);

                    Log::info('HistorySyncService: Accumulated partial close onto existing trade', [
                        'trade_id' => $existingClosedTrade->id,
                        'portfolio_id' => $portfolio->id,
                        'position_id' => $positionId,
                        'deal_pnl' => $fields['netPnl'],
                        'total_pnl' => (float) $existingClosedTrade->profit_loss + $fields['netPnl'],
                    ]);

                    continue;
                }
            }

            // Case B-1: Cold-start — no trade exists for this position at all.
            // Create a new closed trade from history data.
            $this->createClosedTradeFromDeal(
                $portfolio, $deal, $dealTicket, $positionId,
                $dealTime, $fields, $entryDeal
            );
        }

        if (! empty($brokerTransactionRows)) {
            DB::table('broker_transactions')->insertOrIgnore($brokerTransactionRows);
        }
    }

    /**
     * Create a fully-closed trade record directly from history data.
     *
     * Delegates row construction to HistoryDealProcessor::buildTradeRow() which
     * correctly populates entry_price and opened_at from the entryDeal when
     * available.
     *
     * @param  array{exitPrice: float, profit: float, swap: float, commission: float, netPnl: float}  $fields
     * @param  array<string, mixed>|null  $entryDeal
     */
    private function createClosedTradeFromDeal(
        Portfolio $portfolio,
        array $deal,
        string $dealTicket,
        string $positionId,
        Carbon $dealTime,
        array $fields,
        ?array $entryDeal = null
    ): void {
        $row = HistoryDealProcessor::buildTradeRow(
            portfolio: $portfolio,
            deal: $deal,
            dealTicket: $dealTicket,
            positionId: $positionId,
            dealTime: $dealTime,
            exitPrice: $fields['exitPrice'],
            netPnl: $fields['netPnl'],
            swap: $fields['swap'],
            commission: $fields['commission'],
            entryDeal: $entryDeal,
        );

        try {
            // Use Eloquent::create() so model observers and events fire normally.
            // Remove timestamp keys that Eloquent manages itself to avoid conflicts.
            unset($row['created_at'], $row['updated_at']);
            Trade::create($row);

            Log::info('HistorySyncService: Created cold-start closed trade', [
                'portfolio_id' => $portfolio->id,
                'deal_ticket' => $dealTicket,
                'position_id' => $positionId,
                'symbol' => $row['symbol'] ?? '',
                'net_pnl' => $fields['netPnl'],
            ]);
        } catch (UniqueConstraintViolationException) {
            Log::debug('HistorySyncService: Duplicate deal skipped (race condition)', [
                'deal_ticket' => $dealTicket,
            ]);
        }
    }

    /**
     * Check if a closing deal has already been recorded for this portfolio.
     *
     * Per-deal DB query is acceptable here: live packets have ≤500 deals
     * and this service is only called during a single sync transaction.
     */
    private function dealAlreadyRecorded(int $portfolioId, string $dealTicket): bool
    {
        return DB::table('trades')
            ->where('portfolio_id', $portfolioId)
            ->where('mt5_deal_ticket', $dealTicket)
            ->exists();
    }
}
