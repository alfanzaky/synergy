<?php

namespace Tests\Feature\MetaTrader;

use App\Enums\TradeStatus;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Services\MetaTrader\HistoryImportService;
use App\Services\MetaTrader\HistorySyncService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * HistoryReconciliationTest
 *
 * Regression tests for MT5 trade reconstruction:
 *
 *  Bug 1 — Trade type was inverted.
 *    trades.type must come from the opening deal (entry=in), not the closing deal.
 *
 *  Bug 2 — Partial close PnL was lost.
 *    Multiple entry=out deals for the same position_id must be aggregated into
 *    ONE trade row. external_id = position_id (one trade per MT5 position).
 *
 * Test schema includes UNIQUE(portfolio_id, external_id) matching production.
 */
class HistoryReconciliationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default'                     => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default'                        => 'array',
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createTestSchema();

        Event::fake();
    }

    // ══════════════════════════════════════════════════════════════════════════
    // Bug 1: Trade type must come from opening deal
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * Position 67078623: opening deal type=sell → stored type=sell.
     */
    public function test_sell_opening_position_stored_as_sell_type(): void
    {
        $portfolio = $this->makePortfolio();

        $deals = [
            ['ticket' => '67078623', 'type' => 'sell', 'entry' => 'in', 'position_id' => '67078623', 'symbol' => 'XAUUSD', 'price' => 4221.20, 'profit' => 0.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 3600],
            ['ticket' => '67078624', 'type' => 'buy', 'entry' => 'out', 'position_id' => '67078623', 'symbol' => 'XAUUSD', 'price' => 4219.41, 'profit' => 1.79, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time()],
        ];

        app(HistoryImportService::class)->import($portfolio, $deals, 1, 1);

        $trade = Trade::where('portfolio_id', $portfolio->id)->first();
        $this->assertNotNull($trade);
        $this->assertSame('sell', $trade->getRawOriginal('type'));
        $this->assertSame('67078623', $trade->external_id);
        $this->assertEqualsWithDelta(1.79, (float) $trade->profit_loss, 0.001);
    }

    /**
     * Position opened BUY → stored type=buy.
     */
    public function test_buy_opening_position_stored_as_buy_type(): void
    {
        $portfolio = $this->makePortfolio();

        $deals = [
            ['ticket' => '67079001', 'type' => 'buy', 'entry' => 'in', 'position_id' => '67079001', 'symbol' => 'XAUUSD', 'price' => 4073.40, 'profit' => 0.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 7200],
            ['ticket' => '67079002', 'type' => 'sell', 'entry' => 'out', 'position_id' => '67079001', 'symbol' => 'XAUUSD', 'price' => 4088.17, 'profit' => 14.77, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time()],
        ];

        app(HistoryImportService::class)->import($portfolio, $deals, 1, 1);

        $trade = Trade::where('portfolio_id', $portfolio->id)->first();
        $this->assertNotNull($trade);
        $this->assertSame('buy', $trade->getRawOriginal('type'));
        $this->assertSame('67079001', $trade->external_id);
        $this->assertEqualsWithDelta(14.77, (float) $trade->profit_loss, 0.001);
    }

    /**
     * Type fix via HistorySyncService (live webhook path).
     */
    public function test_type_correctness_applies_to_live_sync_path(): void
    {
        $portfolio = $this->makePortfolio();

        $deals = [
            ['ticket' => '77000001', 'type' => 'sell', 'entry' => 'in', 'position_id' => '77000001', 'symbol' => 'EURUSD', 'price' => 1.0950, 'profit' => 0.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.1, 'time' => time() - 1800],
            ['ticket' => '77000002', 'type' => 'buy', 'entry' => 'out', 'position_id' => '77000001', 'symbol' => 'EURUSD', 'price' => 1.0930, 'profit' => 20.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.1, 'time' => time()],
        ];

        app(HistorySyncService::class)->sync($portfolio, $deals, []);

        $trade = Trade::where('portfolio_id', $portfolio->id)->first();
        $this->assertNotNull($trade);
        $this->assertSame('sell', $trade->getRawOriginal('type'));
        $this->assertEqualsWithDelta(20.0, (float) $trade->profit_loss, 0.001);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // Bug 2: Partial close — one trade per position with aggregated PnL
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * Real case: position 63131608 has two OUT deals.
     *   out ticket 61965604 profit -5.55
     *   out ticket 61980279 profit -12.74
     * Must produce ONE trade row with external_id=63131608, profit_loss=-18.29.
     */
    public function test_partial_close_produces_one_trade_with_aggregated_pnl(): void
    {
        $portfolio = $this->makePortfolio();

        $deals = [
            ['ticket' => '63131607', 'type' => 'sell', 'entry' => 'in', 'position_id' => '63131608', 'symbol' => 'XAUUSD', 'price' => 3300.00, 'profit' => 0.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.02, 'time' => time() - 5000],
            ['ticket' => '61965604', 'type' => 'buy', 'entry' => 'out', 'position_id' => '63131608', 'symbol' => 'XAUUSD', 'price' => 3305.55, 'profit' => -5.55, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 3000],
            ['ticket' => '61980279', 'type' => 'buy', 'entry' => 'out', 'position_id' => '63131608', 'symbol' => 'XAUUSD', 'price' => 3312.74, 'profit' => -12.74, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 1000],
        ];

        app(HistoryImportService::class)->import($portfolio, $deals, 1, 1);

        // Exactly one trade for this position
        $trades = Trade::where('portfolio_id', $portfolio->id)->get();
        $this->assertCount(1, $trades, 'One position must produce exactly one trade row');

        $trade = $trades->first();
        $this->assertSame('63131608', $trade->external_id, 'external_id must be the MT5 position_id');
        $this->assertSame('sell', $trade->getRawOriginal('type'), 'Type must come from entry deal (sell)');
        $this->assertEqualsWithDelta(-18.29, (float) $trade->profit_loss, 0.01,
            'profit_loss must be SUM of all OUT deal profits: -5.55 + -12.74 = -18.29');
        // mt5_deal_ticket stores the last closing deal
        $this->assertSame('61980279', $trade->mt5_deal_ticket);
    }

    /**
     * Partial close via HistorySyncService (live incremental path).
     */
    public function test_partial_close_via_live_sync_produces_one_trade(): void
    {
        $portfolio = $this->makePortfolio();

        $deals = [
            ['ticket' => 'LS-IN', 'type' => 'sell', 'entry' => 'in', 'position_id' => 'LS-POS', 'symbol' => 'GBPUSD', 'price' => 1.2700, 'profit' => 0.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.2, 'time' => time() - 5000],
            ['ticket' => 'LS-OUT1', 'type' => 'buy', 'entry' => 'out', 'position_id' => 'LS-POS', 'symbol' => 'GBPUSD', 'price' => 1.2680, 'profit' => 4.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.1, 'time' => time() - 3000],
            ['ticket' => 'LS-OUT2', 'type' => 'buy', 'entry' => 'out', 'position_id' => 'LS-POS', 'symbol' => 'GBPUSD', 'price' => 1.2650, 'profit' => 10.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.1, 'time' => time() - 1000],
        ];

        app(HistorySyncService::class)->sync($portfolio, $deals, []);

        $trades = Trade::where('portfolio_id', $portfolio->id)->get();
        $this->assertCount(1, $trades, 'Live sync: one position must produce one trade');
        $this->assertSame('sell', $trades->first()->getRawOriginal('type'));
        $this->assertEqualsWithDelta(14.0, (float) $trades->first()->profit_loss, 0.01,
            'Live sync: profit_loss must be 4+10=14');
    }

    /**
     * Three-way partial close: 1 open + 3 out deals → 1 trade.
     */
    public function test_three_way_partial_close_aggregated(): void
    {
        $portfolio = $this->makePortfolio();

        $deals = [
            ['ticket' => 'T3-IN',   'type' => 'buy', 'entry' => 'in',  'position_id' => 'T3', 'symbol' => 'EURUSD', 'price' => 1.1000, 'profit' => 0.0,  'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.3, 'time' => time() - 8000],
            ['ticket' => 'T3-OUT1', 'type' => 'sell', 'entry' => 'out', 'position_id' => 'T3', 'symbol' => 'EURUSD', 'price' => 1.1020, 'profit' => 2.0,  'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.1, 'time' => time() - 6000],
            ['ticket' => 'T3-OUT2', 'type' => 'sell', 'entry' => 'out', 'position_id' => 'T3', 'symbol' => 'EURUSD', 'price' => 1.0980, 'profit' => -2.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.1, 'time' => time() - 4000],
            ['ticket' => 'T3-OUT3', 'type' => 'sell', 'entry' => 'out', 'position_id' => 'T3', 'symbol' => 'EURUSD', 'price' => 1.1050, 'profit' => 5.0,  'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.1, 'time' => time() - 1000],
        ];

        app(HistoryImportService::class)->import($portfolio, $deals, 1, 1);

        $this->assertDatabaseCount('trades', 1);
        $trade = Trade::where('portfolio_id', $portfolio->id)->first();
        $this->assertSame('T3', $trade->external_id);
        $this->assertSame('buy', $trade->getRawOriginal('type'));
        $this->assertEqualsWithDelta(5.0, (float) $trade->profit_loss, 0.01, '2+(-2)+5=5');
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PnL reconciliation: SUM(profit_loss) must match raw OUT deal total
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * SUM(profit_loss) must equal SUM(netPnl) from all entry=out deals.
     */
    public function test_sum_profit_loss_reconciles_with_out_deal_total(): void
    {
        $portfolio = $this->makePortfolio();

        $deals = [
            // Position P1: single close
            ['ticket' => 'P1-IN',  'type' => 'sell', 'entry' => 'in',  'position_id' => 'P1', 'symbol' => 'XAUUSD', 'price' => 4221.20, 'profit' => 0.0,   'swap' => 0.0,   'commission' => 0.0,   'volume' => 0.01, 'time' => time() - 6000],
            ['ticket' => 'P1-OUT', 'type' => 'buy',  'entry' => 'out', 'position_id' => 'P1', 'symbol' => 'XAUUSD', 'price' => 4219.41, 'profit' => 1.79,  'swap' => -0.50, 'commission' => -0.30, 'volume' => 0.01, 'time' => time() - 5000],
            // Position P2: single close
            ['ticket' => 'P2-IN',  'type' => 'buy',  'entry' => 'in',  'position_id' => 'P2', 'symbol' => 'XAUUSD', 'price' => 4073.40, 'profit' => 0.0,   'swap' => 0.0,   'commission' => 0.0,   'volume' => 0.01, 'time' => time() - 4000],
            ['ticket' => 'P2-OUT', 'type' => 'sell', 'entry' => 'out', 'position_id' => 'P2', 'symbol' => 'XAUUSD', 'price' => 4088.17, 'profit' => 14.77, 'swap' => -0.20, 'commission' => -0.15, 'volume' => 0.01, 'time' => time() - 3000],
            // Position P3: two partial closes
            ['ticket' => 'P3-IN',   'type' => 'sell', 'entry' => 'in',  'position_id' => 'P3', 'symbol' => 'GBPUSD', 'price' => 1.2700, 'profit' => 0.0,   'swap' => 0.0,   'commission' => 0.0,   'volume' => 0.2,  'time' => time() - 2000],
            ['ticket' => 'P3-OUT1', 'type' => 'buy',  'entry' => 'out', 'position_id' => 'P3', 'symbol' => 'GBPUSD', 'price' => 1.2750, 'profit' => -5.00, 'swap' => -0.50, 'commission' => -0.25, 'volume' => 0.1,  'time' => time() - 1500],
            ['ticket' => 'P3-OUT2', 'type' => 'buy',  'entry' => 'out', 'position_id' => 'P3', 'symbol' => 'GBPUSD', 'price' => 1.2780, 'profit' => -8.00, 'swap' => -0.50, 'commission' => -0.25, 'volume' => 0.1,  'time' => time() - 1000],
        ];

        app(HistoryImportService::class)->import($portfolio, $deals, 1, 1);

        // 3 positions → 3 trades (P3's 2 OUT deals are aggregated)
        $this->assertDatabaseCount('trades', 3);

        $sumPnl = (float) Trade::where('portfolio_id', $portfolio->id)->sum('profit_loss');

        // Expected: SUM of all OUT deal netPnl (profit+swap+commission)
        //   P1: 1.79 + (-0.50) + (-0.30)  = 0.99
        //   P2: 14.77 + (-0.20) + (-0.15) = 14.42
        //   P3: (-5.00-0.50-0.25) + (-8.00-0.50-0.25) = -5.75 + -8.75 = -14.50
        //   Total: 0.99 + 14.42 + (-14.50) = 0.91
        $expected = (1.79 - 0.50 - 0.30) + (14.77 - 0.20 - 0.15) + (-5.00 - 0.50 - 0.25 + -8.00 - 0.50 - 0.25);
        $this->assertEqualsWithDelta($expected, $sumPnl, 0.01,
            'SUM(profit_loss) must equal SUM of all OUT deal netPnl');

        // Verify swap/commission stored in their own columns
        $totalSwap = (float) Trade::where('portfolio_id', $portfolio->id)->sum('swap');
        $totalComm = (float) Trade::where('portfolio_id', $portfolio->id)->sum('commission');
        $this->assertEqualsWithDelta(-0.50 + -0.20 + -0.50 + -0.50, $totalSwap, 0.01);
        $this->assertEqualsWithDelta(-0.30 + -0.15 + -0.25 + -0.25, $totalComm, 0.01);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // Balance/deposit exclusion
    // ══════════════════════════════════════════════════════════════════════════

    public function test_balance_deposit_excluded_from_trades(): void
    {
        $portfolio = $this->makePortfolio();

        $deals = [
            ['ticket' => 'DEP-01', 'type' => 'balance', 'profit' => 412.00, 'comment' => 'Client deposit', 'time' => time() - 10000],
            ['ticket' => 'T-IN',  'type' => 'sell', 'entry' => 'in',  'position_id' => 'T1', 'symbol' => 'XAUUSD', 'price' => 4221.20, 'profit' => 0.0, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 5000],
            ['ticket' => 'T-OUT', 'type' => 'buy',  'entry' => 'out', 'position_id' => 'T1', 'symbol' => 'XAUUSD', 'price' => 4219.41, 'profit' => 1.79, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time()],
        ];

        app(HistoryImportService::class)->import($portfolio, $deals, 1, 1);

        $this->assertDatabaseCount('trades', 1);
        $this->assertDatabaseHas('broker_transactions', [
            'portfolio_id' => $portfolio->id,
            'external_id'  => 'DEP-01',
            'type'         => 'deposit',
            'amount'       => '412.00',
        ]);

        $trade = Trade::where('portfolio_id', $portfolio->id)->first();
        $this->assertSame('sell', $trade->getRawOriginal('type'));
        $this->assertEqualsWithDelta(1.79, (float) $trade->profit_loss, 0.001);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // Full reconciliation scenario
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * Mixed scenario: deposit + 2 normal positions + 1 partial-close position.
     * Verifies: trade count, SUM(profit_loss), trade types, deposit exclusion,
     * and external_id = position_id for all trades.
     */
    public function test_full_reconciliation_with_partial_close_and_deposit(): void
    {
        $portfolio = $this->makePortfolio();

        $deals = [
            // Deposit
            ['ticket' => 'DEP', 'type' => 'balance', 'profit' => 412.00, 'comment' => 'Deposit', 'time' => time() - 20000],

            // Position A: SELL → profit 1.79
            ['ticket' => 'A-IN',  'type' => 'sell', 'entry' => 'in',  'position_id' => 'A', 'symbol' => 'XAUUSD', 'price' => 4221.20, 'profit' => 0.0,   'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 15000],
            ['ticket' => 'A-OUT', 'type' => 'buy',  'entry' => 'out', 'position_id' => 'A', 'symbol' => 'XAUUSD', 'price' => 4219.41, 'profit' => 1.79,  'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 10000],

            // Position B: BUY → profit 14.77
            ['ticket' => 'B-IN',  'type' => 'buy',  'entry' => 'in',  'position_id' => 'B', 'symbol' => 'XAUUSD', 'price' => 4073.40, 'profit' => 0.0,   'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 9000],
            ['ticket' => 'B-OUT', 'type' => 'sell', 'entry' => 'out', 'position_id' => 'B', 'symbol' => 'XAUUSD', 'price' => 4088.17, 'profit' => 14.77, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 5000],

            // Position C: partial close SELL → 2 OUT deals aggregated
            ['ticket' => 'C-IN',   'type' => 'sell', 'entry' => 'in',  'position_id' => 'C', 'symbol' => 'GBPUSD', 'price' => 1.2700, 'profit' => 0.0,    'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.02, 'time' => time() - 8000],
            ['ticket' => 'C-OUT1', 'type' => 'buy',  'entry' => 'out', 'position_id' => 'C', 'symbol' => 'GBPUSD', 'price' => 1.2750, 'profit' => -5.55,  'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 4000],
            ['ticket' => 'C-OUT2', 'type' => 'buy',  'entry' => 'out', 'position_id' => 'C', 'symbol' => 'GBPUSD', 'price' => 1.2800, 'profit' => -12.74, 'swap' => 0.0, 'commission' => 0.0, 'volume' => 0.01, 'time' => time() - 1000],
        ];

        app(HistoryImportService::class)->import($portfolio, $deals, 1, 1);

        // ── 3 positions → 3 trades ───────────────────────────────────────────
        $this->assertDatabaseCount('trades', 3);

        // ── SUM(profit_loss) ─────────────────────────────────────────────────
        $sumPnl = (float) Trade::where('portfolio_id', $portfolio->id)->sum('profit_loss');
        $expected = 1.79 + 14.77 + (-5.55 + -12.74); // = -1.73
        $this->assertEqualsWithDelta($expected, $sumPnl, 0.01);

        // ── Trade types ──────────────────────────────────────────────────────
        $tradeA = Trade::where('portfolio_id', $portfolio->id)->where('external_id', 'A')->first();
        $this->assertSame('sell', $tradeA->getRawOriginal('type'));
        $this->assertEqualsWithDelta(1.79, (float) $tradeA->profit_loss, 0.001);

        $tradeB = Trade::where('portfolio_id', $portfolio->id)->where('external_id', 'B')->first();
        $this->assertSame('buy', $tradeB->getRawOriginal('type'));
        $this->assertEqualsWithDelta(14.77, (float) $tradeB->profit_loss, 0.001);

        $tradeC = Trade::where('portfolio_id', $portfolio->id)->where('external_id', 'C')->first();
        $this->assertSame('sell', $tradeC->getRawOriginal('type'));
        $this->assertEqualsWithDelta(-18.29, (float) $tradeC->profit_loss, 0.01,
            'Partial close: -5.55 + -12.74 = -18.29');

        // ── Deposit in broker_transactions ────────────────────────────────────
        $this->assertDatabaseHas('broker_transactions', [
            'external_id' => 'DEP',
            'type' => 'deposit',
            'amount' => '412.00',
        ]);
        $this->assertDatabaseMissing('trades', ['mt5_deal_ticket' => 'DEP']);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // Helpers
    // ══════════════════════════════════════════════════════════════════════════

    private function makePortfolio(): Portfolio
    {
        $user = User::factory()->create();

        return Portfolio::factory()->for($user)->create([
            'connection_type' => 'manual',
            'balance'         => 0.00,
            'broker_timezone' => 0,
        ]);
    }

    /**
     * Schema includes UNIQUE(portfolio_id, external_id) matching production.
     */
    private function createTestSchema(): void
    {
        Schema::dropIfExists('portfolio_financial_snapshots');
        Schema::dropIfExists('broker_transactions');
        Schema::dropIfExists('trades');
        Schema::dropIfExists('watchlists');
        Schema::dropIfExists('portfolios');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token', 100)->nullable();
            $table->string('tier')->default('free');
            $table->timestamps();
        });

        Schema::create('portfolios', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->decimal('balance', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('equity', 15, 2)->default(0);
            $table->unsignedBigInteger('equity_last_updated_at')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('connection_type')->default('manual');
            $table->string('broker_platform')->nullable();
            $table->string('meta_api_account_id')->nullable();
            $table->string('broker_server')->nullable();
            $table->string('connection_status')->default('disconnected');
            $table->timestamp('last_sync_at')->nullable();
            $table->string('webhook_token', 32)->nullable()->unique();
            $table->tinyInteger('broker_timezone')->default(0);
            $table->string('broker_timezone_mode')->default('fixed_offset');
            $table->tinyInteger('broker_timezone_offset')->default(0);
            $table->string('broker_timezone_label')->nullable();
            $table->json('broker_timezone_config')->nullable();
            $table->timestamps();
        });

        Schema::create('watchlists', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('portfolio_financial_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->decimal('balance', 15, 2);
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('equity', 15, 2)->default(0);
            $table->unsignedBigInteger('timestamp');
            $table->string('source')->default('manual');
            $table->timestamps();
        });

        Schema::create('trades', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('portfolio_id');
            $table->string('external_id')->nullable();
            $table->string('mt5_deal_ticket')->nullable();
            $table->string('symbol', 20);
            $table->string('type', 10);
            $table->decimal('volume', 15, 8);
            $table->decimal('entry_price', 15, 8);
            $table->decimal('sl', 18, 8)->nullable();
            $table->decimal('tp', 18, 8)->nullable();
            $table->decimal('exit_price', 15, 8)->nullable();
            $table->string('status', 10)->default('open');
            $table->decimal('profit_loss', 15, 2)->nullable();
            $table->decimal('swap', 15, 2)->nullable()->default(0);
            $table->decimal('commission', 15, 2)->nullable()->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->softDeletes();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Production constraint — required to verify partial-close aggregation
            $table->unique(['portfolio_id', 'external_id'], 'trades_portfolio_external_unique');
        });

        Schema::create('broker_transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->string('external_id')->nullable()->unique();
            $table->string('type');
            $table->decimal('amount', 15, 2);
            $table->string('comment')->nullable();
            $table->timestamp('transacted_at')->nullable();
            $table->timestamps();
        });
    }
}
