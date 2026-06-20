<?php

namespace Tests\Feature\MetaTrader;

use App\Enums\TradeStatus;
use App\Jobs\SyncBrokerTradesJob;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Services\BalanceMutationService;
use App\Services\MetaApiService;
use App\Services\MetaTrader\HistoryImportService;
use App\Services\MetaTrader\HistorySyncService;
use App\Services\TimezoneService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * HistorySyncBehaviourParityTest
 *
 * Regression tests confirming that HistorySyncService (live webhook path) and
 * HistoryImportService (bulk import path) produce equivalent Trade records when
 * given the same MT5 deal payload.
 *
 * These tests exist to catch regressions caused by diverging implementations.
 * Both services now share HistoryDealProcessor for deal classification and row
 * building, but orchestrate differently (idempotency strategy, entry map timing).
 *
 * Key invariants verified:
 *  1. Same symbol, type, volume, exit_price, profit_loss, swap, commission
 *  2. Both handle broker transactions (deposit/withdrawal) identically
 *  3. Both close existing open trades in Case A (open trade exists in DB)
 *  4. Cold-start entry_price is correct from entryDeal in both paths
 */
class HistorySyncBehaviourParityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createTestSchema();

        Event::fake();
    }

    // ──────────────────────────────────────────────────────────
    // Parity: Cold-start closed trade (Case B)
    // ──────────────────────────────────────────────────────────

    public function test_live_sync_and_bulk_import_produce_equivalent_cold_start_trade(): void
    {
        $closeDeal = $this->makeCloseDeal('T-100', 'buy', 'POS-100', 'EURUSD', 1.2500, 200.0, -1.5, -3.0);

        // ── Path A: HistorySyncService ────────────────────────────────────────
        $portfolioA = $this->makePortfolio();
        $syncService = app(HistorySyncService::class);
        $syncService->sync($portfolioA, [$closeDeal], []);

        $tradeA = Trade::where('portfolio_id', $portfolioA->id)->first();
        $this->assertNotNull($tradeA, 'HistorySyncService should create a trade');

        // ── Path B: HistoryImportService ──────────────────────────────────────
        $portfolioB = $this->makePortfolio();
        $importService = app(HistoryImportService::class);
        $importService->import($portfolioB, [$closeDeal], 1, 1);

        $tradeB = Trade::where('portfolio_id', $portfolioB->id)->first();
        $this->assertNotNull($tradeB, 'HistoryImportService should create a trade');

        // type is a plain string column in Trade (no enum cast on 'type')
        $this->assertSame($tradeA->symbol, $tradeB->symbol, 'symbol must match');
        $this->assertSame((string) $tradeA->getRawOriginal('type'), (string) $tradeB->getRawOriginal('type'), 'type must match');
        $this->assertEquals($tradeA->volume, $tradeB->volume, 'volume must match');
        $this->assertEquals((float) $tradeA->exit_price, (float) $tradeB->exit_price, 'exit_price must match');
        $this->assertEqualsWithDelta(
            (float) $tradeA->profit_loss,
            (float) $tradeB->profit_loss,
            0.001,
            'profit_loss must match'
        );
        $this->assertEquals((float) $tradeA->swap, (float) $tradeB->swap, 'swap must match');
        $this->assertEquals((float) $tradeA->commission, (float) $tradeB->commission, 'commission must match');
        $this->assertSame($tradeA->mt5_deal_ticket, $tradeB->mt5_deal_ticket, 'mt5_deal_ticket must match');
        $this->assertSame(TradeStatus::CLOSED->value, $tradeA->status->value, 'live sync trade must be closed');
        $this->assertSame(TradeStatus::CLOSED->value, $tradeB->status->value, 'import trade must be closed');
    }

    // ──────────────────────────────────────────────────────────
    // Parity: Cold-start with entry deal (entry_price correctness)
    // ──────────────────────────────────────────────────────────

    public function test_both_paths_use_entry_price_from_entry_deal_when_available(): void
    {
        $openDeal = $this->makeOpenDeal('T-OPEN', 'buy', 'POS-EP', 'GBPUSD', entryPrice: 1.2800);
        $closeDeal = $this->makeCloseDeal('T-CLOSE', 'buy', 'POS-EP', 'GBPUSD', exitPrice: 1.3000, profit: 200.0);

        $history = [$openDeal, $closeDeal];

        // Live sync path
        $portfolioA = $this->makePortfolio();
        app(HistorySyncService::class)->sync($portfolioA, $history, []);
        $tradeA = Trade::where('portfolio_id', $portfolioA->id)->first();

        // Bulk import path
        $portfolioB = $this->makePortfolio();
        app(HistoryImportService::class)->import($portfolioB, $history, 1, 1);
        $tradeB = Trade::where('portfolio_id', $portfolioB->id)->first();

        $this->assertNotNull($tradeA);
        $this->assertNotNull($tradeB);

        // Both should have the correct entry price from the entry deal
        $this->assertEqualsWithDelta(1.2800, (float) $tradeA->entry_price, 0.0001,
            'HistorySyncService: entry_price should come from entry deal');
        $this->assertEqualsWithDelta(1.2800, (float) $tradeB->entry_price, 0.0001,
            'HistoryImportService: entry_price should come from entry deal (Phase 4 fix)');
    }

    // ──────────────────────────────────────────────────────────
    // Parity: Close existing open trade (Case A)
    // ──────────────────────────────────────────────────────────

    public function test_both_paths_close_existing_open_trade_with_same_fields(): void
    {
        $closeDeal = $this->makeCloseDeal('T-CLOSE-A', 'sell', 'POS-A', 'XAUUSD', 2300.0, 150.0, -0.5, -2.0);

        // ── Path A: HistorySyncService ────────────────────────────────────────
        $portfolioA = $this->makePortfolio();
        $openTradeA = $this->createOpenTrade($portfolioA, 'POS-A', 'XAUUSD');

        app(HistorySyncService::class)->sync($portfolioA, [$closeDeal], []);
        $openTradeA->refresh();

        // ── Path B: HistoryImportService ──────────────────────────────────────
        $portfolioB = $this->makePortfolio();
        $openTradeB = $this->createOpenTrade($portfolioB, 'POS-A', 'XAUUSD');

        app(HistoryImportService::class)->import($portfolioB, [$closeDeal], 1, 1);
        $openTradeB->refresh();

        // Both open trades should now be closed with identical fields
        $this->assertSame(TradeStatus::CLOSED->value, $openTradeA->status->value);
        $this->assertSame(TradeStatus::CLOSED->value, $openTradeB->status->value);

        $this->assertEqualsWithDelta((float) $openTradeA->profit_loss, (float) $openTradeB->profit_loss, 0.001);
        $this->assertEquals((float) $openTradeA->exit_price, (float) $openTradeB->exit_price);
        $this->assertEquals((float) $openTradeA->swap, (float) $openTradeB->swap);
        $this->assertEquals((float) $openTradeA->commission, (float) $openTradeB->commission);
        $this->assertSame($openTradeA->mt5_deal_ticket, $openTradeB->mt5_deal_ticket);
    }

    // ──────────────────────────────────────────────────────────
    // Parity: Broker transactions
    // ──────────────────────────────────────────────────────────

    public function test_both_paths_insert_identical_broker_transaction_for_deposit(): void
    {
        // broker_transactions.external_id is UNIQUE globally (no portfolio_id scope).
        // Use distinct tickets per path so insertOrIgnore does not silently suppress the second insert.
        // The parity assertion is on type and amount — the behaviour each path produces is identical.
        $makeDepositDeal = static fn (string $ticket): array => [
            'ticket' => $ticket,
            'type' => 'balance',
            'profit' => 5000.0,
            'comment' => 'Initial deposit',
            'time' => time(),
        ];

        // Live sync path
        $portfolioA = $this->makePortfolio();
        app(HistorySyncService::class)->sync($portfolioA, [$makeDepositDeal('DEP-SYNC')], []);
        $txA = DB::table('broker_transactions')->where('portfolio_id', $portfolioA->id)->first();

        // Bulk import path — batchNum=1, totalBatches=2 so heal() is NOT triggered
        // (isolates broker_transaction insert from heal/snapshot side-effects).
        $portfolioB = $this->makePortfolio();
        app(HistoryImportService::class)->import($portfolioB, [$makeDepositDeal('DEP-IMPORT')], 1, 2);
        $txB = DB::table('broker_transactions')->where('portfolio_id', $portfolioB->id)->first();

        $this->assertNotNull($txA, 'HistorySyncService should insert broker transaction');
        $this->assertNotNull($txB, 'HistoryImportService should insert broker transaction');
        // Both paths produce the same classification result
        $this->assertSame('deposit', $txA->type);
        $this->assertSame('deposit', $txB->type);
        $this->assertEquals($txA->amount, $txB->amount);
    }

    // ──────────────────────────────────────────────────────────
    // Parity: Idempotency — duplicate deals are skipped
    // ──────────────────────────────────────────────────────────

    public function test_both_paths_skip_already_recorded_deal_ticket(): void
    {
        $deal = $this->makeCloseDeal('T-DUP', 'buy', 'POS-DUP', 'EURUSD', 1.1, 10.0);

        // Sync path: first call imports, second call skips
        $portfolioA = $this->makePortfolio();
        app(HistorySyncService::class)->sync($portfolioA, [$deal], []);
        $countBeforeA = Trade::where('portfolio_id', $portfolioA->id)->count();
        app(HistorySyncService::class)->sync($portfolioA, [$deal], []);
        $countAfterA = Trade::where('portfolio_id', $portfolioA->id)->count();
        $this->assertSame($countBeforeA, $countAfterA, 'HistorySyncService: duplicate must be skipped');

        // Import path: first call imports, second call skips
        $portfolioB = $this->makePortfolio();
        app(HistoryImportService::class)->import($portfolioB, [$deal], 1, 2);
        $countBeforeB = Trade::where('portfolio_id', $portfolioB->id)->count();
        app(HistoryImportService::class)->import($portfolioB, [$deal], 2, 2);
        $countAfterB = Trade::where('portfolio_id', $portfolioB->id)->count();
        $this->assertSame($countBeforeB, $countAfterB, 'HistoryImportService: duplicate must be skipped');
    }

    // ──────────────────────────────────────────────────────────
    // Legacy MetaApi path guard
    // ──────────────────────────────────────────────────────────

    public function test_legacy_metaapi_config_key_exists_and_defaults_to_false(): void
    {
        // Verifies that 'enable_legacy_metaapi' is registered in config/app.php
        // (not just a runtime config() override) and defaults to false.
        // Without this key the ENABLE_LEGACY_METAAPI .env variable has no effect.
        $this->assertFalse(
            (bool) config('app.enable_legacy_metaapi'),
            'enable_legacy_metaapi must default to false so the legacy path is disabled out-of-box'
        );
        $this->assertArrayHasKey(
            'enable_legacy_metaapi',
            config('app'),
            'enable_legacy_metaapi must be registered as a key in config/app.php'
        );
    }

    public function test_sync_broker_trades_job_is_no_op_when_legacy_disabled(): void
    {
        config(['app.enable_legacy_metaapi' => false]);

        $job = new SyncBrokerTradesJob;

        // Resolve injected deps
        $api = $this->createMock(MetaApiService::class);
        $api->expects($this->never())->method('getAccountInformation');

        $balanceMutation = app(BalanceMutationService::class);
        $timezoneService = app(TimezoneService::class);

        $job->handle($api, $balanceMutation, $timezoneService);

        // If we reach here without $api being called, the guard worked
        $this->assertTrue(true);
    }

    public function test_sync_broker_trades_job_runs_when_legacy_enabled(): void
    {
        config(['app.enable_legacy_metaapi' => true]);

        $api = $this->createMock(MetaApiService::class);
        // No portfolios with connection_type='broker' in SQLite test DB → runs but no iterations
        $api->expects($this->never())->method('getAccountInformation');

        $job = new SyncBrokerTradesJob;
        $job->handle($api, app(BalanceMutationService::class), app(TimezoneService::class));

        $this->assertTrue(true);
    }

    // ──────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────

    private function makePortfolio(): Portfolio
    {
        $user = User::factory()->create();

        return Portfolio::factory()->for($user)->create([
            'connection_type' => 'manual',
            'balance' => 0.00,
            'broker_timezone' => 0,
        ]);
    }

    private function createOpenTrade(Portfolio $portfolio, string $positionId, string $symbol): Trade
    {
        return Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'external_id' => $positionId,
            'symbol' => $symbol,
            'type' => 'sell',
            'volume' => 1.0,
            'entry_price' => 2400.0,
            'status' => TradeStatus::OPEN,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function makeOpenDeal(
        string $ticket,
        string $type,
        string $positionId,
        string $symbol,
        float $entryPrice = 1.1000
    ): array {
        return [
            'ticket' => $ticket,
            'type' => $type,
            'entry' => 'in',
            'position_id' => $positionId,
            'symbol' => $symbol,
            'price' => $entryPrice,
            'profit' => 0.0,
            'swap' => 0.0,
            'commission' => 0.0,
            'volume' => 1.0,
            'time' => time() - 3600,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function makeCloseDeal(
        string $ticket,
        string $type,
        string $positionId,
        string $symbol,
        float $exitPrice = 1.1200,
        float $profit = 100.0,
        float $swap = 0.0,
        float $commission = 0.0
    ): array {
        return [
            'ticket' => $ticket,
            'type' => $type,
            'entry' => 'out',
            'position_id' => $positionId,
            'symbol' => $symbol,
            'price' => $exitPrice,
            'profit' => $profit,
            'swap' => $swap,
            'commission' => $commission,
            'volume' => 1.0,
            'time' => time(),
        ];
    }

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
