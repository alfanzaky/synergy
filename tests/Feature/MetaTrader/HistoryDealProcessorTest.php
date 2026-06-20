<?php

namespace Tests\Feature\MetaTrader;

use App\Models\Portfolio;
use App\Models\User;
use App\Services\MetaTrader\HistoryDealProcessor;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * HistoryDealProcessorTest
 *
 * Pure unit tests for the stateless HistoryDealProcessor.
 * No database needed — we use TestCase only for Carbon/app() support.
 */
class HistoryDealProcessorTest extends TestCase
{
    // ──────────────────────────────────────────────────────────
    // classify()
    // ──────────────────────────────────────────────────────────

    public function test_classify_returns_balance_for_balance_type(): void
    {
        $deal = ['type' => 'balance', 'ticket' => 'T1', 'profit' => 1000.0];
        $this->assertSame(HistoryDealProcessor::CLASS_BALANCE, HistoryDealProcessor::classify($deal));
    }

    public function test_classify_returns_balance_for_uppercase_balance_type(): void
    {
        $deal = ['type' => 'BALANCE', 'ticket' => 'T1', 'profit' => -500.0];
        $this->assertSame(HistoryDealProcessor::CLASS_BALANCE, HistoryDealProcessor::classify($deal));
    }

    public function test_classify_returns_skip_for_unknown_type(): void
    {
        foreach (['credit', 'fee', 'commission', 'bonus', 'unknown'] as $type) {
            $deal = ['type' => $type, 'ticket' => 'T1'];
            $this->assertSame(
                HistoryDealProcessor::CLASS_SKIP,
                HistoryDealProcessor::classify($deal),
                "Expected skip for type={$type}"
            );
        }
    }

    public function test_classify_returns_trade_open_for_buy_in(): void
    {
        $deal = ['type' => 'buy', 'entry' => 'in', 'ticket' => 'T1', 'position_id' => 'P1'];
        $this->assertSame(HistoryDealProcessor::CLASS_TRADE_OPEN, HistoryDealProcessor::classify($deal));
    }

    public function test_classify_returns_trade_open_for_sell_in(): void
    {
        $deal = ['type' => 'sell', 'entry' => 'in', 'ticket' => 'T1', 'position_id' => 'P1'];
        $this->assertSame(HistoryDealProcessor::CLASS_TRADE_OPEN, HistoryDealProcessor::classify($deal));
    }

    public function test_classify_returns_trade_close_for_buy_out(): void
    {
        $deal = ['type' => 'buy', 'entry' => 'out', 'ticket' => 'T2', 'position_id' => 'P1'];
        $this->assertSame(HistoryDealProcessor::CLASS_TRADE_CLOSE, HistoryDealProcessor::classify($deal));
    }

    public function test_classify_returns_trade_close_for_sell_out(): void
    {
        $deal = ['type' => 'sell', 'entry' => 'out', 'ticket' => 'T2', 'position_id' => 'P1'];
        $this->assertSame(HistoryDealProcessor::CLASS_TRADE_CLOSE, HistoryDealProcessor::classify($deal));
    }

    public function test_classify_returns_trade_close_for_out_by(): void
    {
        $deal = ['type' => 'buy', 'entry' => 'out_by', 'ticket' => 'T2', 'position_id' => 'P1'];
        $this->assertSame(HistoryDealProcessor::CLASS_TRADE_CLOSE, HistoryDealProcessor::classify($deal));
    }

    public function test_classify_returns_trade_open_for_backward_compat_when_ticket_equals_position_id(): void
    {
        // Backward compat: no 'entry' field, position_id === ticket → treat as open
        $deal = ['type' => 'buy', 'ticket' => 'T1', 'position_id' => 'T1'];
        $this->assertSame(HistoryDealProcessor::CLASS_TRADE_OPEN, HistoryDealProcessor::classify($deal));
    }

    public function test_classify_returns_trade_close_for_backward_compat_when_ticket_differs_from_position_id(): void
    {
        // Backward compat: no 'entry' field, position_id !== ticket → treat as close
        $deal = ['type' => 'buy', 'ticket' => 'T2', 'position_id' => 'T1'];
        $this->assertSame(HistoryDealProcessor::CLASS_TRADE_CLOSE, HistoryDealProcessor::classify($deal));
    }

    // ──────────────────────────────────────────────────────────
    // toBrokerTransactionRow()
    // ──────────────────────────────────────────────────────────

    public function test_to_broker_transaction_row_marks_positive_amount_as_deposit(): void
    {
        $deal = ['ticket' => 'DEP-1', 'profit' => 1000.0, 'comment' => 'Client deposit'];
        $time = Carbon::now();
        $row = HistoryDealProcessor::toBrokerTransactionRow($deal, 42, $time);

        $this->assertSame('deposit', $row['type']);
        $this->assertSame(1000.0, $row['amount']);
        $this->assertSame(42, $row['portfolio_id']);
        $this->assertSame('DEP-1', $row['external_id']);
        $this->assertSame('Client deposit', $row['comment']);
    }

    public function test_to_broker_transaction_row_marks_negative_amount_as_withdrawal(): void
    {
        $deal = ['ticket' => 'WD-1', 'profit' => -500.0, 'comment' => ''];
        $time = Carbon::now();
        $row = HistoryDealProcessor::toBrokerTransactionRow($deal, 99, $time);

        $this->assertSame('withdrawal', $row['type']);
        $this->assertSame(500.0, $row['amount']); // abs()
    }

    public function test_to_broker_transaction_row_treats_zero_as_deposit(): void
    {
        $deal = ['ticket' => 'Z-1', 'profit' => 0.0];
        $row = HistoryDealProcessor::toBrokerTransactionRow($deal, 1, Carbon::now());
        $this->assertSame('deposit', $row['type']);
    }

    // ──────────────────────────────────────────────────────────
    // extractDealFields()
    // ──────────────────────────────────────────────────────────

    public function test_extract_deal_fields_returns_correct_named_values(): void
    {
        $deal = [
            'price' => 1.2500,
            'profit' => 100.0,
            'swap' => -2.5,
            'commission' => -5.0,
        ];

        $fields = HistoryDealProcessor::extractDealFields($deal);

        $this->assertSame(1.25, $fields['exitPrice']);
        $this->assertSame(100.0, $fields['profit']);
        $this->assertSame(-2.5, $fields['swap']);
        $this->assertSame(-5.0, $fields['commission']);
        $this->assertEqualsWithDelta(92.5, $fields['netPnl'], 0.0001); // 100 - 2.5 - 5
    }

    public function test_extract_deal_fields_defaults_missing_keys_to_zero(): void
    {
        $fields = HistoryDealProcessor::extractDealFields([]);

        $this->assertSame(0.0, $fields['exitPrice']);
        $this->assertSame(0.0, $fields['profit']);
        $this->assertSame(0.0, $fields['swap']);
        $this->assertSame(0.0, $fields['commission']);
        $this->assertSame(0.0, $fields['netPnl']);
    }

    // ──────────────────────────────────────────────────────────
    // buildTradeRow()
    // ──────────────────────────────────────────────────────────

    public function test_build_trade_row_without_entry_deal_has_zero_entry_price(): void
    {
        $row = $this->buildRow(entryDeal: null);

        $this->assertSame(0.0, $row['entry_price']);
        $this->assertStringContainsString('Cold-start', $row['notes']);
    }

    public function test_build_trade_row_with_entry_deal_uses_entry_price(): void
    {
        $entryDeal = ['price' => 1.1234, 'time' => time()];
        $row = $this->buildRow(entryDeal: $entryDeal);

        $this->assertSame(1.1234, $row['entry_price']);
        $this->assertStringContainsString('Auto-Paired', $row['notes']);
    }

    // When entryDeal is provided: type comes from entry deal type directly
    public function test_build_trade_row_uses_entry_deal_type_buy(): void
    {
        // Entry deal says BUY → stored as buy regardless of closing deal type
        $row = $this->buildRow(
            entryDeal: ['type' => 'buy', 'price' => 1.1000, 'time' => time()],
            closingDealType: 'sell', // MT5 closing a BUY appears as sell
        );
        $this->assertSame('buy', $row['type'], 'Entry deal type=buy must store trade as buy');
    }

    public function test_build_trade_row_uses_entry_deal_type_sell(): void
    {
        // Entry deal says SELL → stored as sell regardless of closing deal type
        $row = $this->buildRow(
            entryDeal: ['type' => 'sell', 'price' => 1.1000, 'time' => time()],
            closingDealType: 'buy', // MT5 closing a SELL appears as buy
        );
        $this->assertSame('sell', $row['type'], 'Entry deal type=sell must store trade as sell');
    }

    // Cold-start (no entryDeal): type is inferred by inverting the closing deal type
    public function test_build_trade_row_cold_start_inverts_buy_closing_to_sell(): void
    {
        // Closing deal type=buy means position was SELL → stored as sell
        $row = $this->buildRow(entryDeal: null, closingDealType: 'buy');
        $this->assertSame('sell', $row['type'], 'Cold-start: closing deal type=buy → trade type=sell (MT5 inversion)');
    }

    public function test_build_trade_row_cold_start_inverts_sell_closing_to_buy(): void
    {
        // Closing deal type=sell means position was BUY → stored as buy
        $row = $this->buildRow(entryDeal: null, closingDealType: 'sell');
        $this->assertSame('buy', $row['type'], 'Cold-start: closing deal type=sell → trade type=buy (MT5 inversion)');
    }

    public function test_build_trade_row_includes_all_required_db_fields(): void
    {
        $row = $this->buildRow();

        $requiredFields = [
            'user_id', 'portfolio_id', 'external_id', 'mt5_deal_ticket',
            'symbol', 'type', 'volume', 'entry_price', 'exit_price',
            'status', 'profit_loss', 'swap', 'commission',
            'opened_at', 'closed_at', 'notes', 'created_at', 'updated_at',
        ];

        foreach ($requiredFields as $field) {
            $this->assertArrayHasKey($field, $row, "Missing required field: {$field}");
        }
    }

    public function test_build_trade_row_status_is_closed(): void
    {
        $row = $this->buildRow();
        $this->assertSame('closed', $row['status']);
    }

    public function test_build_trade_row_external_id_is_position_id(): void
    {
        $row = $this->buildRow();
        $this->assertSame('POS-X', $row['external_id'], 'external_id must be positionId (one trade per MT5 position)');
    }

    // ──────────────────────────────────────────────────────────
    // aggregateClosingDeals()
    // ──────────────────────────────────────────────────────────

    public function test_aggregate_closing_deals_sums_profit_swap_commission(): void
    {
        $deals = [
            ['ticket' => 'D1', 'price' => 1.1050, 'profit' => 25.0, 'swap' => -0.5, 'commission' => -0.3, 'volume' => 0.5, 'time' => 1000],
            ['ticket' => 'D2', 'price' => 1.1080, 'profit' => 40.0, 'swap' => -0.2, 'commission' => -0.1, 'volume' => 0.5, 'time' => 2000],
        ];

        $agg = HistoryDealProcessor::aggregateClosingDeals($deals);

        $this->assertEqualsWithDelta(25.0 + 40.0 + (-0.5 - 0.2) + (-0.3 - 0.1), $agg['netPnl'], 0.001,
            'netPnl = SUM(profit) + SUM(swap) + SUM(commission)');
        $this->assertEqualsWithDelta(-0.7, $agg['swap'], 0.001);
        $this->assertEqualsWithDelta(-0.4, $agg['commission'], 0.001);
        $this->assertEqualsWithDelta(1.0, $agg['volume'], 0.001, 'volume = SUM');
        $this->assertSame(1.1080, $agg['exitPrice'], 'exit price = last deal price');
        $this->assertSame('D2', $agg['lastDealTicket'], 'last deal ticket = latest');
        $this->assertSame(2000, $agg['closedAt']);
    }

    public function test_aggregate_closing_deals_single_deal(): void
    {
        $deals = [
            ['ticket' => 'ONLY', 'price' => 1.2345, 'profit' => 10.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.1, 'time' => 5000],
        ];

        $agg = HistoryDealProcessor::aggregateClosingDeals($deals);

        $this->assertEqualsWithDelta(10.0, $agg['netPnl'], 0.001);
        $this->assertSame('ONLY', $agg['lastDealTicket']);
    }

    public function test_aggregate_closing_deals_negative_profit(): void
    {
        $deals = [
            ['ticket' => 'L1', 'price' => 1.2750, 'profit' => -5.55, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => 100],
            ['ticket' => 'L2', 'price' => 1.2800, 'profit' => -12.74, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => 200],
        ];

        $agg = HistoryDealProcessor::aggregateClosingDeals($deals);

        $this->assertEqualsWithDelta(-18.29, $agg['netPnl'], 0.001,
            'Must match real case: -5.55 + -12.74 = -18.29');
    }

    // ──────────────────────────────────────────────────────────
    // buildPositionRow()
    // ──────────────────────────────────────────────────────────

    public function test_build_position_row_external_id_is_position_id(): void
    {
        $portfolio = new Portfolio;
        $portfolio->id = 10;
        $portfolio->user_id = 1;
        $portfolio->broker_timezone = 0;

        $closingDeal = ['type' => 'buy', 'symbol' => 'XAUUSD', 'sl' => 0, 'tp' => 0];

        $row = HistoryDealProcessor::buildPositionRow(
            portfolio: $portfolio,
            closingDeal: $closingDeal,
            positionId: '63131608',
            lastDealTicket: '61980279',
            closedAt: Carbon::now(),
            exitPrice: 3312.74,
            netPnl: -18.29,
            swap: 0.0,
            commission: 0.0,
            volume: 0.02,
        );

        $this->assertSame('63131608', $row['external_id']);
        $this->assertSame('61980279', $row['mt5_deal_ticket']);
        $this->assertSame('sell', $row['type'], 'Cold-start: closing buy → trade type sell');
        $this->assertEqualsWithDelta(-18.29, $row['profit_loss'], 0.001);
        $this->assertSame('closed', $row['status']);
    }

    // ──────────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────────

    /**
     * Build a trade row via HistoryDealProcessor::buildTradeRow().
     *
     * @param  array<string, mixed>|null  $entryDeal   Opening (entry=in) deal, or null for cold-start
     * @param  string                     $closingDealType  The MT5 closing deal type ('buy'|'sell')
     * @return array<string, mixed>
     */
    private function buildRow(
        ?array $entryDeal = null,
        string $closingDealType = 'sell', // default closing deal type (close of a BUY position)
    ): array {
        $user = new User(['id' => 1, 'name' => 'Test', 'email' => 'test@test.com']);
        $user->id = 1;

        $portfolio = new Portfolio;
        $portfolio->id = 10;
        $portfolio->user_id = 1;
        $portfolio->broker_timezone = 0;

        // The closing deal — its 'type' is the OPPOSITE of the position direction in MT5
        $deal = [
            'type' => $closingDealType,
            'symbol' => 'EURUSD',
            'volume' => 1.0,
            'price' => 1.1200,
            'profit' => 50.0,
            'swap' => 0.0,
            'commission' => 0.0,
            'sl' => 0.0,
            'tp' => 0.0,
            'time' => time(),
        ];

        return HistoryDealProcessor::buildTradeRow(
            portfolio: $portfolio,
            deal: $deal,
            dealTicket: 'TICKET-X',
            positionId: 'POS-X',
            dealTime: Carbon::now(),
            exitPrice: 1.1200,
            netPnl: 50.0,
            swap: 0.0,
            commission: 0.0,
            entryDeal: $entryDeal,
        );
    }
}
