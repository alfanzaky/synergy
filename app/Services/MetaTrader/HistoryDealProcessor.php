<?php

namespace App\Services\MetaTrader;

use App\Enums\TradeStatus;
use App\Enums\TradeType;
use App\Models\Portfolio;
use Carbon\Carbon;

/**
 * HistoryDealProcessor
 *
 * Stateless utility that holds the pure MT5 deal-classification and
 * field-extraction logic shared by HistorySyncService (live webhook sync)
 * and HistoryImportService (bulk MQ5 history import).
 *
 * Each service has its own orchestration strategy (idempotency approach,
 * open-trade lookup, batch limits). This class only owns the parts that
 * were duplicated: classify a deal, extract numeric fields, and build
 * canonical row arrays for the database.
 *
 * All methods are stateless. They do not touch the database
 * and have no side-effects.
 */
class HistoryDealProcessor
{
    /** Deal represents a deposit or withdrawal (type=BALANCE in MT5). */
    public const CLASS_BALANCE = 'balance';

    /** Deal is an opening entry — skip for trade-close processing. */
    public const CLASS_TRADE_OPEN = 'trade_open';

    /** Deal is a closing entry — should produce a Trade record. */
    public const CLASS_TRADE_CLOSE = 'trade_close';

    /** Deal type is unknown or irrelevant — skip entirely. */
    public const CLASS_SKIP = 'skip';

    /**
     * Classify a raw MT5 deal array into one of four categories.
     *
     * Classification rules:
     *  1. type=balance           → CLASS_BALANCE   (deposit/withdrawal)
     *  2. type not in [buy,sell] → CLASS_SKIP      (commission, fee, etc.)
     *  3. entry=in               → CLASS_TRADE_OPEN (opening leg — skip close processing)
     *  4. entry empty && positionId==ticket → CLASS_TRADE_OPEN (backward compat heuristic)
     *  5. otherwise              → CLASS_TRADE_CLOSE
     */
    public static function classify(array $deal): string
    {
        $dealType = strtolower($deal['type'] ?? 'unknown');
        $entryDir = strtolower($deal['entry'] ?? '');
        $positionId = (string) ($deal['position_id'] ?? '');
        $dealTicket = (string) ($deal['ticket'] ?? '');

        if ($dealType === 'balance') {
            return self::CLASS_BALANCE;
        }

        if (! in_array($dealType, ['buy', 'sell'], true)) {
            return self::CLASS_SKIP;
        }

        if ($entryDir === 'in') {
            return self::CLASS_TRADE_OPEN;
        }

        // Backward compat: payloads without 'entry' field — treat as open when positionId===ticket
        if ($entryDir === '' && $positionId !== '' && $positionId === $dealTicket) {
            return self::CLASS_TRADE_OPEN;
        }

        return self::CLASS_TRADE_CLOSE;
    }

    /**
     * Build a broker_transactions row for a balance (deposit/withdrawal) deal.
     *
     * Caller is responsible for ensuring classify() returned CLASS_BALANCE first.
     *
     * @return array<string, mixed>
     */
    public static function toBrokerTransactionRow(
        array $deal,
        int $portfolioId,
        Carbon $dealTime,
        ?string $accountCurrency = null
    ): array {
        $amount = Mt5MoneyNormalizer::normalize($deal['profit'] ?? 0, $accountCurrency);

        return [
            'portfolio_id' => $portfolioId,
            'external_id' => (string) ($deal['ticket'] ?? ''),
            'type' => $amount >= 0 ? 'deposit' : 'withdrawal',
            'amount' => abs($amount),
            'comment' => $deal['comment'] ?? '',
            'transacted_at' => $dealTime,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Extract the numeric trade fields from a closing deal.
     *
     * Returns a named array so callers can use array destructuring cleanly:
     *
     *   ['exitPrice' => $exitPrice, 'netPnl' => $netPnl, ...] = HistoryDealProcessor::extractDealFields($deal);
     *
     * netPnl = profit + swap + commission — the full net realised P&L for a closing deal.
     * Callers store this in trades.profit_loss, and swap/commission in their own columns.
     *
     * @return array{exitPrice: float, profit: float, swap: float, commission: float, netPnl: float}
     */
    public static function extractDealFields(array $deal, ?string $accountCurrency = null): array
    {
        $exitPrice = (float) ($deal['price'] ?? 0);
        $profit = Mt5MoneyNormalizer::normalize($deal['profit'] ?? 0, $accountCurrency);
        $swap = Mt5MoneyNormalizer::normalize($deal['swap'] ?? 0, $accountCurrency);
        $commission = Mt5MoneyNormalizer::normalize($deal['commission'] ?? 0, $accountCurrency);

        return [
            'exitPrice'  => $exitPrice,
            'profit'     => $profit,
            'swap'       => $swap,
            'commission' => $commission,
            'netPnl'     => $profit + $swap + $commission,
        ];
    }

    /**
     * Aggregate multiple closing (entry=out) deals for the same position_id
     * into a single set of trade-level values.
     *
     * This handles MT5 partial closes: a position may have 2+ closing deals,
     * each with its own profit/swap/commission. For Ultrader's journal model
     * we want ONE trade row per MT5 position, so we aggregate:
     *
     *   profit_loss = SUM(profit + swap + commission) over all closing deals
     *   swap        = SUM(swap) over all closing deals
     *   commission  = SUM(commission) over all closing deals
     *   exit_price  = last closing deal's price (the final exit)
     *   closed_at   = last closing deal's time
     *   mt5_deal_ticket = last closing deal's ticket
     *   volume      = SUM(volume) over all closing deals
     *
     * @param  array<int, array<string, mixed>>  $closingDeals  All entry=out deals for one position
     * @return array{
     *     netPnl: float,
     *     swap: float,
     *     commission: float,
     *     exitPrice: float,
     *     closedAt: int,
     *     lastDealTicket: string,
     *     volume: float,
     * }
     */
    public static function aggregateClosingDeals(array $closingDeals, ?string $accountCurrency = null): array
    {
        $totalProfit = 0.0;
        $totalSwap = 0.0;
        $totalCommission = 0.0;
        $totalVolume = 0.0;
        $lastTime = 0;
        $lastPrice = 0.0;
        $lastTicket = '';

        foreach ($closingDeals as $deal) {
            $totalProfit += Mt5MoneyNormalizer::normalize($deal['profit'] ?? 0, $accountCurrency);
            $totalSwap += Mt5MoneyNormalizer::normalize($deal['swap'] ?? 0, $accountCurrency);
            $totalCommission += Mt5MoneyNormalizer::normalize($deal['commission'] ?? 0, $accountCurrency);
            $totalVolume += (float) ($deal['volume'] ?? 0);

            $dealTime = (int) ($deal['time'] ?? 0);
            if ($dealTime >= $lastTime) {
                $lastTime = $dealTime;
                $lastPrice = (float) ($deal['price'] ?? 0);
                $lastTicket = (string) ($deal['ticket'] ?? '');
            }
        }

        return [
            'netPnl'         => $totalProfit + $totalSwap + $totalCommission,
            'swap'           => $totalSwap,
            'commission'     => $totalCommission,
            'exitPrice'      => $lastPrice,
            'closedAt'       => $lastTime,
            'lastDealTicket' => $lastTicket,
            'volume'         => $totalVolume,
        ];
    }

    /**
     * Build the full database row for a closed trade from pre-aggregated position data.
     *
     * This is the position-level builder used by bulk import and bootstrap paths
     * where all deals for a position are available upfront and have been aggregated
     * via aggregateClosingDeals().
     *
     * ── MT5 Trade Type Rule ──────────────────────────────────────────────────
     * trades.type MUST reflect the OPENING deal direction, not the closing deal.
     * In MT5:
     *   • Opening a BUY position → entry deal type = "buy"
     *   • Closing that BUY        → closing deal type = "sell"  ← inverted!
     *   • Opening a SELL position → entry deal type = "sell"
     *   • Closing that SELL       → closing deal type = "buy"   ← inverted!
     *
     * Therefore: when entryDeal is available, read type from entryDeal.
     * When only the closing deal is available (cold-start), invert it.
     * ────────────────────────────────────────────────────────────────────────
     *
     * @param  array<string, mixed>       $closingDeal  A representative closing deal (for symbol/sl/tp)
     * @param  array<string, mixed>|null  $entryDeal    The opening (entry=in) deal for this position
     * @return array<string, mixed>
     */
    public static function buildPositionRow(
        Portfolio $portfolio,
        array $closingDeal,
        string $positionId,
        string $lastDealTicket,
        Carbon $closedAt,
        float $exitPrice,
        float $netPnl,
        float $swap,
        float $commission,
        float $volume,
        ?array $entryDeal = null,
    ): array {
        $symbol = strtoupper($closingDeal['symbol'] ?? '');
        $brokerOffset = $portfolio->broker_timezone ?? 0;

        // ── Trade type: MUST come from the OPENING deal (entry=in) ───────────
        if ($entryDeal !== null) {
            $openingType = strtolower($entryDeal['type'] ?? 'buy');
        } else {
            // Invert closing deal type to recover opening direction
            $closingType = strtolower($closingDeal['type'] ?? 'sell');
            $openingType = $closingType === 'buy' ? 'sell' : 'buy';
        }
        $type = $openingType === 'buy' ? TradeType::BUY : TradeType::SELL;

        // Entry price from opening deal
        $entryPrice = $entryDeal ? (float) ($entryDeal['price'] ?? 0) : 0.0;

        // opened_at from entry deal; fallback to closed_at
        if ($entryDeal && isset($entryDeal['time'])) {
            $openedAt = self::brokerTimeToCarbon((int) $entryDeal['time'], $brokerOffset);
        } else {
            $openedAt = $closedAt;
        }

        $notes = $entryDeal
            ? 'Imported from history (Auto-Paired)'
            : 'Imported from history (Cold-start)';

        return [
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            // external_id = position_id — one trade per MT5 position
            'external_id' => $positionId ?: $lastDealTicket,
            'mt5_deal_ticket' => $lastDealTicket,
            'symbol' => $symbol,
            'type' => $type instanceof TradeType ? $type->value : (string) $type,
            'volume' => $volume,
            'entry_price' => $entryPrice,
            'sl' => (float) ($closingDeal['sl'] ?? 0),
            'tp' => (float) ($closingDeal['tp'] ?? 0),
            'exit_price' => $exitPrice,
            'status' => TradeStatus::CLOSED instanceof TradeStatus
                ? TradeStatus::CLOSED->value
                : (string) TradeStatus::CLOSED,
            'profit_loss' => $netPnl,
            'swap' => $swap,
            'commission' => $commission,
            'opened_at' => $openedAt,
            'closed_at' => $closedAt,
            'notes' => $notes,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Build the full database row for a cold-start closed trade (single closing deal).
     *
     * Used by HistorySyncService for live/incremental processing where deals
     * arrive one at a time and position-level grouping is not possible.
     *
     * For bulk import paths that have all deals available, use
     * aggregateClosingDeals() + buildPositionRow() instead.
     *
     * @param  array<string, mixed>|null  $entryDeal  The opening (entry=in) deal for this position
     * @return array<string, mixed>
     */
    public static function buildTradeRow(
        Portfolio $portfolio,
        array $deal,
        string $dealTicket,
        string $positionId,
        Carbon $dealTime,
        float $exitPrice,
        float $netPnl,
        float $swap,
        float $commission,
        ?array $entryDeal = null,
    ): array {
        return self::buildPositionRow(
            portfolio: $portfolio,
            closingDeal: $deal,
            positionId: $positionId,
            lastDealTicket: $dealTicket,
            closedAt: $dealTime,
            exitPrice: $exitPrice,
            netPnl: $netPnl,
            swap: $swap,
            commission: $commission,
            volume: (float) ($deal['volume'] ?? 0),
            entryDeal: $entryDeal,
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Internal helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Convert a Unix timestamp emitted as broker server wall-clock seconds into UTC.
     *
     * Broker offset is in integer hours (e.g. +3 for EET).
     */
    private static function brokerTimeToCarbon(int $unixTimestamp, int $brokerOffsetHours): Carbon
    {
        return Carbon::createFromTimestampUTC($unixTimestamp)->subHours($brokerOffsetHours);
    }
}
