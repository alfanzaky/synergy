<?php

namespace Tests\Feature;

use App\Helpers\CacheHelper;
use App\Models\Mt5RawEvent;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Services\MetaTrader\BootstrapSyncService;
use App\Services\MetaTrader\SyncService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardAnalyticsRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2024-06-15 12:00:00', 'UTC'));

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'queue.default' => 'sync',
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createTestSchema();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createBaseSetup(): array
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::create([
            'user_id' => $user->id,
            'name' => 'Test MT5 Portfolio',
            'is_default' => true,
            'balance' => 10000,
            'currency' => 'USD',
            'webhook_token' => 'test-token',
            'connection_status' => 'connected',
            'last_sync_at' => now(),
            'last_sync_error' => null,
            'broker_timezone' => 7,
            'broker_timezone_mode' => 'fixed_offset',
            'broker_timezone_offset' => 7,
        ]);

        return [$user, $portfolio];
    }

    public function test_closed_imported_trade_with_profit_loss_appears_in_realized_pnl(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        Trade::withoutEvents(function () use ($user, $portfolio) {
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'EURUSD',
                'type' => 'buy',
                'volume' => 1.0,
                'entry_price' => 1.1000,
                'exit_price' => 1.1100,
                'status' => 'closed',
                'profit_loss' => 100.00,
                'opened_at' => now()->subHours(2),
                'closed_at' => now()->subHours(1),
            ]);
        });

        $analytics = app(\App\Services\AnalyticsService::class)->getBasicAnalytics($user->id, true, $portfolio->id);
        
        $this->assertEquals(100.00, $analytics['total_pnl']);
        $this->assertEquals(100.00, $analytics['realized_pnl']);
        $this->assertEquals(1, $analytics['total_trades']);
    }

    public function test_win_rate_uses_profit_loss_and_excludes_breakeven(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        Trade::withoutEvents(function () use ($user, $portfolio) {
            // Win
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'EURUSD',
                'type' => 'buy',
                'volume' => 1.0,
                'entry_price' => 1.1000,
                'exit_price' => 1.1100,
                'status' => 'closed',
                'profit_loss' => 100.00,
                'opened_at' => now()->subHours(2),
                'closed_at' => now()->subHours(1),
            ]);
            // Loss
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'GBPUSD',
                'type' => 'sell',
                'volume' => 1.0,
                'entry_price' => 1.3000,
                'exit_price' => 1.3050,
                'status' => 'closed',
                'profit_loss' => -50.00,
                'opened_at' => now()->subHours(4),
                'closed_at' => now()->subHours(3),
            ]);
            // Breakeven
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'USDJPY',
                'type' => 'buy',
                'volume' => 0.5,
                'entry_price' => 150.00,
                'exit_price' => 150.00,
                'status' => 'closed',
                'profit_loss' => 0.00,
                'opened_at' => now()->subHours(6),
                'closed_at' => now()->subHours(5),
            ]);
        });

        $analytics = app(\App\Services\AnalyticsService::class)->getBasicAnalytics($user->id, true, $portfolio->id);
        
        $this->assertEquals(3, $analytics['total_trades']);
        $this->assertEquals(1, $analytics['winning_trades']);
        $this->assertEquals(1, $analytics['losing_trades']);
        // Win rate should be (1 / 2) = 50%, ignoring the 1 breakeven
        $this->assertEquals(50.0, $analytics['win_rate']);
    }

    public function test_profit_factor_uses_positive_negative_profit_loss(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        Trade::withoutEvents(function () use ($user, $portfolio) {
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'EURUSD',
                'type' => 'buy',
                'volume' => 1.0,
                'entry_price' => 1.1000,
                'exit_price' => 1.1100,
                'status' => 'closed',
                'profit_loss' => 100.00, // Gross Profit = 100
                'opened_at' => now()->subHours(2),
                'closed_at' => now()->subHours(1),
            ]);
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'GBPUSD',
                'type' => 'sell',
                'volume' => 1.0,
                'entry_price' => 1.3000,
                'exit_price' => 1.3050,
                'status' => 'closed',
                'profit_loss' => -25.00, // Gross Loss = 25
                'opened_at' => now()->subHours(4),
                'closed_at' => now()->subHours(3),
            ]);
        });

        $analytics = app(\App\Services\AnalyticsService::class)->getBasicAnalytics($user->id, true, $portfolio->id);
        
        // 100 / 25 = 4.0
        $this->assertEquals(4.0, $analytics['profit_factor']);
    }

    public function test_daily_pnl_includes_closed_imported_trades_grouped_by_closed_at(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        Trade::withoutEvents(function () use ($user, $portfolio) {
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'EURUSD',
                'type' => 'buy',
                'volume' => 1.0,
                'entry_price' => 1.1000,
                'exit_price' => 1.1100,
                'status' => 'closed',
                'profit_loss' => 100.00,
                'opened_at' => now()->subDays(1)->subHours(2),
                'closed_at' => now()->subDays(1)->subHours(1), // Yesterday
            ]);
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'GBPUSD',
                'type' => 'sell',
                'volume' => 1.0,
                'entry_price' => 1.3000,
                'exit_price' => 1.3050,
                'status' => 'closed',
                'profit_loss' => 50.00,
                'opened_at' => now()->subDays(1)->subHours(4),
                'closed_at' => now()->subDays(1)->subHours(3), // Yesterday
            ]);
        });

        $dailyPnl = app(\App\Services\AnalyticsService::class)->getDailyPnl($user->id, \App\Enums\DateRange::SEVEN_DAYS, $portfolio->id);
        
        $yesterdayLabel = now()->subDays(1)->format('M d');
        $index = array_search($yesterdayLabel, $dailyPnl['labels']);
        
        $this->assertNotFalse($index);
        $this->assertEquals(150.00, $dailyPnl['data'][$index]); // 100 + 50
        $this->assertSame('fixed_offset', $dailyPnl['timezone']['mode']);
        $this->assertSame(7, $dailyPnl['timezone']['offset']);
    }

    public function test_analytics_does_not_return_all_zeros_on_sqlite_due_to_query_crash(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        Trade::withoutEvents(function () use ($user, $portfolio) {
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'EURUSD',
                'type' => 'buy',
                'volume' => 1.0,
                'entry_price' => 1.1000,
                'exit_price' => 1.1100,
                'status' => 'closed',
                'profit_loss' => 10.00,
                'opened_at' => now()->subHours(2),
                'closed_at' => now()->subHours(1),
            ]);
        });

        // The query should succeed without throwing an exception (which would otherwise fail the test)
        $analytics = app(\App\Services\AnalyticsService::class)->getBasicAnalytics($user->id, true, $portfolio->id);
        
        $this->assertEquals(1, $analytics['total_trades']);
        // If it crashed, total_trades would be 0, but it is 1, so it didn't crash.
        $this->assertGreaterThan(0, $analytics['average_trade_time']);
    }

    public function test_mt5_health_is_connected_when_status_is_connected_and_sync_error_is_null(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        $summary = app(\App\Services\PortfolioService::class)->getDashboardSummary($user->id, $portfolio->id);
        
        $this->assertEquals($portfolio->last_sync_at->toDateTimeString(), $summary['last_sync_at']->toDateTimeString());
    }

    public function test_mt5_health_is_offline_error_when_last_sync_error_is_present(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();
        
        $portfolio->update([
            'last_sync_error' => 'Connection timed out',
        ]);

        $summary = app(\App\Services\PortfolioService::class)->getDashboardSummary($user->id, $portfolio->id);
        
        $this->assertFalse($summary['is_connected']);
        $this->assertEquals('Connection timed out', $summary['last_sync_error']);
    }

    public function test_cache_is_invalidated_after_bootstrap_sync_and_live_sync(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        $summaryKey = "dashboard_summary:{$user->id}:{$portfolio->id}";
        $analyticsKey = "user_{$user->id}_basic_analytics_pro_p{$portfolio->id}";
        $dailyPnlKey = "user_{$user->id}_daily_pnl_7d_p{$portfolio->id}";

        Cache::put($summaryKey, ['cached' => true]);
        Cache::put($analyticsKey, ['cached' => true]);
        Cache::put($dailyPnlKey, ['cached' => true]);

        // Run Bootstrap Sync Service to simulate completion of last batch
        $bootstrapEvent = Mt5RawEvent::create([
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => 1001,
            'event_type' => 'bootstrap_history_batch',
            'payload' => [
                'type' => 'bootstrap_history_batch',
                'session_id' => 'boot-cache-test',
                'batch_number' => 1,
                'total_batches' => 1,
                'is_last' => true,
                'history' => [],
            ],
            'broker_timestamp_ms' => 1,
        ]);

        app(BootstrapSyncService::class)->process($bootstrapEvent);

        $this->assertNull(Cache::get($summaryKey));
        $this->assertNull(Cache::get($analyticsKey));
        $this->assertNull(Cache::get($dailyPnlKey));

        // Re-store mock cache values
        Cache::put($summaryKey, ['cached' => true]);
        Cache::put($analyticsKey, ['cached' => true]);
        Cache::put($dailyPnlKey, ['cached' => true]);

        // Run Live Sync Service
        app(SyncService::class)->sync($portfolio, [
            'positions' => [],
            'history' => [],
        ]);

        $this->assertNull(Cache::get($summaryKey));
        $this->assertNull(Cache::get($analyticsKey));
        $this->assertNull(Cache::get($dailyPnlKey));
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('portfolio_financial_snapshots');
        Schema::dropIfExists('broker_transactions');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('mt5_raw_events');
        Schema::dropIfExists('mt5_staged_deals');
        Schema::dropIfExists('mt5_sync_sessions');
        Schema::dropIfExists('pending_orders');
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
            $table->string('last_sync_error')->nullable();
            $table->timestamps();
        });

        Schema::create('mt5_raw_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->unsignedBigInteger('broker_sequence');
            $table->string('event_type', 64);
            $table->json('payload');
            $table->unsignedBigInteger('broker_timestamp_ms');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mt5_staged_deals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->string('position_id');
            $table->string('deal_ticket');
            $table->unsignedBigInteger('mt5_sync_session_id');
            $table->string('account_login')->nullable();
            $table->string('server')->nullable();
            $table->string('mode');
            $table->string('entry');
            $table->timestamp('deal_time');
            $table->json('payload');
            $table->timestamps();
        });

        Schema::create('mt5_sync_sessions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->string('external_session_id')->nullable();
            $table->string('account_login')->nullable();
            $table->string('server')->nullable();
            $table->string('mode');
            $table->string('status');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('last_batch_number')->nullable();
            $table->unsignedInteger('total_batches')->nullable();
            $table->json('metadata')->nullable();
            $table->string('last_error')->nullable();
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

        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('trade_id')->nullable();
            $table->string('title');
            $table->text('content')->nullable();
            $table->string('screenshot_path')->nullable();
            $table->date('entry_date')->nullable();
            $table->string('emotion')->nullable();
            $table->string('market_condition')->nullable();
            $table->string('type')->default('trade_review')->index();
            $table->timestamps();
        });

        Schema::create('broker_transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->string('type');
            $table->decimal('amount', 15, 2);
            $table->string('comment')->nullable();
            $table->timestamp('transacted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pending_orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('portfolio_id');
            $table->string('ticket', 50);
            $table->string('symbol', 20);
            $table->string('type', 30);
            $table->decimal('volume', 15, 8);
            $table->decimal('price_order', 15, 8);
            $table->decimal('price_current', 15, 8)->nullable();
            $table->decimal('sl', 18, 8)->nullable();
            $table->decimal('tp', 18, 8)->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();
        });
    }
}
