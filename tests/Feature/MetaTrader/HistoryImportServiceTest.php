<?php

namespace Tests\Feature\MetaTrader;

use App\Enums\TradeStatus;
use App\Models\BrokerTransaction;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Services\MetaTrader\HistoryImportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HistoryImportServiceTest extends TestCase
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
    // Batch limit
    // ──────────────────────────────────────────────────────────

    public function test_import_throws_when_batch_exceeds_max_deals(): void
    {
        $portfolio = $this->makePortfolio();
        $service = app(HistoryImportService::class);

        $oversizedBatch = array_fill(0, HistoryImportService::MAX_DEALS_PER_BATCH + 1, []);

        $this->expectException(\OverflowException::class);

        $service->import($portfolio, $oversizedBatch, 1, 1);
    }

    // ──────────────────────────────────────────────────────────
    // Idempotency
    // ──────────────────────────────────────────────────────────

    public function test_import_skips_already_imported_deal_tickets(): void
    {
        $portfolio = $this->makePortfolio();

        // Pre-insert trade with the same ticket
        Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1.0,
            'entry_price' => 0,
            'status' => TradeStatus::CLOSED,
            'mt5_deal_ticket' => 'TICKET-001',
        ]);

        $service = app(HistoryImportService::class);
        [$imported, $skipped] = $service->import($portfolio, [
            $this->makeDealPayload('TICKET-001', 'buy', 'out', 100.00),
        ], 1, 1);

        $this->assertEquals(0, $imported);
        $this->assertEquals(1, $skipped);
        $this->assertDatabaseCount('trades', 1); // no duplicates
    }

    // ──────────────────────────────────────────────────────────
    // Cold-start: closed trade direct insert (Case B)
    // ──────────────────────────────────────────────────────────

    public function test_import_creates_closed_trade_when_no_matching_open_trade(): void
    {
        $portfolio = $this->makePortfolio();
        $service = app(HistoryImportService::class);

        [$imported, $skipped] = $service->import($portfolio, [
            $this->makeDealPayload('TICKET-100', 'buy', 'out', 250.00, 'XAUUSD', 'POS-100'),
        ], 1, 1);

        $this->assertEquals(1, $imported);
        $this->assertEquals(0, $skipped);
        $this->assertDatabaseHas('trades', [
            'portfolio_id' => $portfolio->id,
            'mt5_deal_ticket' => 'TICKET-100',
            'status' => TradeStatus::CLOSED->value,
            'symbol' => 'XAUUSD',
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // Close existing open trade (Case A)
    // ──────────────────────────────────────────────────────────

    public function test_import_closes_existing_open_trade_by_position_id(): void
    {
        $portfolio = $this->makePortfolio();

        $openTrade = Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'GBPUSD',
            'type' => 'sell',
            'volume' => 0.5,
            'entry_price' => 1.2500,
            'status' => TradeStatus::OPEN,
            'external_id' => 'POS-200',
        ]);

        $service = app(HistoryImportService::class);
        [$imported, $skipped] = $service->import($portfolio, [
            $this->makeDealPayload('TICKET-200', 'sell', 'out', 80.00, 'GBPUSD', 'POS-200'),
        ], 1, 1);

        $this->assertEquals(1, $imported);

        $openTrade->refresh();
        $this->assertEquals(TradeStatus::CLOSED->value, $openTrade->status->value);
        $this->assertEquals('TICKET-200', $openTrade->mt5_deal_ticket);
    }

    // ──────────────────────────────────────────────────────────
    // Broker transactions (deposit/withdrawal)
    // ──────────────────────────────────────────────────────────

    public function test_import_inserts_deposit_broker_transaction(): void
    {
        $portfolio = $this->makePortfolio();
        $service = app(HistoryImportService::class);

        $depositDeal = [
            'ticket' => 'DEP-001',
            'type' => 'balance',
            'profit' => 1000.00,
            'comment' => 'Client deposit',
            'time' => time(),
        ];

        [$imported, $skipped] = $service->import($portfolio, [$depositDeal], 1, 1);

        $this->assertEquals(1, $imported);
        $this->assertDatabaseHas('broker_transactions', [
            'portfolio_id' => $portfolio->id,
            'external_id' => 'DEP-001',
            'type' => 'deposit',
            'amount' => '1000.00',
        ]);
    }

    public function test_import_inserts_withdrawal_broker_transaction(): void
    {
        $portfolio = $this->makePortfolio();
        $service = app(HistoryImportService::class);

        $withdrawalDeal = [
            'ticket' => 'WD-001',
            'type' => 'balance',
            'profit' => -500.00,
            'comment' => 'Client withdrawal',
            'time' => time(),
        ];

        [$imported, $skipped] = $service->import($portfolio, [$withdrawalDeal], 1, 1);

        $this->assertEquals(1, $imported);
        $this->assertDatabaseHas('broker_transactions', [
            'portfolio_id' => $portfolio->id,
            'external_id' => 'WD-001',
            'type' => 'withdrawal',
            'amount' => '500.00',
        ]);
    }

    public function test_import_ignores_duplicate_broker_transactions(): void
    {
        $portfolio = $this->makePortfolio();

        // Pre-existing deposit
        BrokerTransaction::create([
            'portfolio_id' => $portfolio->id,
            'external_id' => 'DEP-DUP',
            'type' => 'deposit',
            'amount' => 500.00,
            'transacted_at' => now(),
        ]);

        $service = app(HistoryImportService::class);
        [$imported] = $service->import($portfolio, [
            ['ticket' => 'DEP-DUP', 'type' => 'balance', 'profit' => 500.00, 'time' => time()],
        ], 1, 1);

        // insertOrIgnore → duplicate is silently skipped, count stays at 1
        $this->assertEquals(0, $imported);
        $this->assertDatabaseCount('broker_transactions', 1);
    }

    // ──────────────────────────────────────────────────────────
    // Skip logic
    // ──────────────────────────────────────────────────────────

    public function test_import_skips_opening_deals(): void
    {
        $portfolio = $this->makePortfolio();
        $service = app(HistoryImportService::class);

        [$imported, $skipped] = $service->import($portfolio, [
            $this->makeDealPayload('TICKET-IN', 'buy', 'in', 0),
        ], 1, 1);

        $this->assertEquals(0, $imported);
        $this->assertEquals(1, $skipped);
    }

    public function test_import_skips_unknown_deal_types(): void
    {
        $portfolio = $this->makePortfolio();
        $service = app(HistoryImportService::class);

        [$imported, $skipped] = $service->import($portfolio, [
            ['ticket' => 'T-999', 'type' => 'credit', 'profit' => 0, 'time' => time()],
        ], 1, 1);

        $this->assertEquals(0, $imported);
        $this->assertEquals(1, $skipped);
    }

    // ──────────────────────────────────────────────────────────
    // Post-import heal
    // ──────────────────────────────────────────────────────────

    public function test_last_batch_triggers_heal_and_recalculates_balance(): void
    {
        $portfolio = $this->makePortfolio(['balance' => 0.00]);
        $service = app(HistoryImportService::class);

        // Import a closed trade with profit 300
        $service->import($portfolio, [
            $this->makeDealPayload('TICKET-H1', 'buy', 'out', 300.00, 'EURUSD', 'POS-H1'),
        ], 1, 1); // batchNum == totalBatches → triggers heal

        $portfolio->refresh();
        $this->assertEquals('300.00', $portfolio->balance);
    }

    public function test_intermediate_batch_does_not_trigger_heal(): void
    {
        $portfolio = $this->makePortfolio(['balance' => 9999.00]);
        $service = app(HistoryImportService::class);

        // batchNum=1, totalBatches=3 → not last batch → no heal
        $service->import($portfolio, [
            $this->makeDealPayload('TICKET-MID', 'buy', 'out', 100.00, 'EURUSD', 'POS-MID'),
        ], 1, 3);

        $portfolio->refresh();
        // Balance should NOT be healed yet
        $this->assertEquals('9999.00', $portfolio->balance);
    }

    // ──────────────────────────────────────────────────────────
    // helpers
    // ──────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makePortfolio(array $overrides = []): Portfolio
    {
        $user = User::factory()->create();

        return Portfolio::factory()->for($user)->create(array_merge([
            'connection_type' => 'manual',
            'balance' => 0.00,
            'broker_timezone' => 0,
            'broker_timezone_mode' => 'fixed_offset',
            'broker_timezone_offset' => 0,
        ], $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    private function makeDealPayload(
        string $ticket,
        string $type,
        string $entry,
        float $profit,
        string $symbol = 'EURUSD',
        string $positionId = ''
    ): array {
        return [
            'ticket' => $ticket,
            'type' => $type,
            'entry' => $entry,
            'profit' => $profit,
            'swap' => 0,
            'commission' => 0,
            'price' => 1.1000,
            'volume' => 1.0,
            'symbol' => $symbol,
            'position_id' => $positionId ?: $ticket,
            'time' => time(),
        ];
    }

    public function test_import_regression_mt5_timestamp_normalization(): void
    {
        $portfolio = $this->makePortfolio([
            'broker_timezone' => 7,
            'broker_timezone_mode' => 'fixed_offset',
            'broker_timezone_offset' => 7,
        ]);
        $service = app(HistoryImportService::class);

        $entryDeal = [
            'ticket' => 'ENTRY-66378850',
            'type' => 'buy',
            'entry' => 'in',
            'profit' => 0,
            'swap' => 0,
            'commission' => 0,
            'price' => 4076.13,
            'volume' => 1.0,
            'symbol' => 'US500',
            'position_id' => '66378850',
            'time' => 1781200581,
        ];

        $exitDeal = [
            'ticket' => 'EXIT-66378850',
            'type' => 'sell',
            'entry' => 'out',
            'profit' => 12.04,
            'swap' => 0,
            'commission' => 0,
            'price' => 4088.17,
            'volume' => 1.0,
            'symbol' => 'US500',
            'position_id' => '66378850',
            'time' => 1781203321,
        ];

        [$imported, $skipped] = $service->import($portfolio, [$entryDeal, $exitDeal], 1, 1);

        $this->assertEquals(1, $imported);

        $trade = Trade::where('external_id', '66378850')->first();
        $this->assertNotNull($trade);

        // MT5 broker wall-clock timestamp with fixed UTC+7 profile is normalized back to UTC.
        $this->assertEquals('2026-06-11 10:56:21', $trade->opened_at->toDateTimeString());
        $this->assertEquals('2026-06-11 11:42:01', $trade->closed_at->toDateTimeString());

        // expected duration = about 45 minutes (2740 seconds)
        $this->assertEquals(2740, $trade->opened_at->diffInSeconds($trade->closed_at));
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
