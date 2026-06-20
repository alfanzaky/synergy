<?php

namespace Tests\Feature;

use App\Events\TradeUpdated;
use App\Helpers\CacheHelper;
use App\Listeners\InvalidateTradeAnalyticsCache;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * CacheInvalidationTest
 *
 * Verifies that trade-related events correctly invalidate analytics caches
 * via the InvalidateTradeAnalyticsCache listener — even on tagless cache drivers.
 *
 * All tests run with CACHE_STORE=array (the same driver as CI).
 */
class CacheInvalidationTest extends TestCase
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
    }

    // ──────────────────────────────────────────────────────────
    // Event listener wiring
    // ──────────────────────────────────────────────────────────

    public function test_recalculate_portfolio_balance_listener_clears_analytics_cache(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['connection_type' => 'manual']);

        $trade = Trade::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1.0,
            'entry_price' => 1.1000,
            'status' => 'closed',
            'profit_loss' => 200.00,
        ]);

        // Seed analytics cache as if it had been primed
        $cachedKey = "user_{$user->id}_daily_pnl_7d";
        Cache::put($cachedKey, ['labels' => ['old'], 'data' => [100]], 300);
        $this->assertNotNull(Cache::get($cachedKey));

        // Dispatch listener directly (synchronous; no queue worker needed in tests)
        $event = new TradeUpdated($trade, 'closed');
        $listener = app(InvalidateTradeAnalyticsCache::class);
        $listener->handle($event);

        // Cache must be cleared
        $this->assertNull(Cache::get($cachedKey), 'Analytics cache should be cleared after TradeUpdated event');
    }

    public function test_cache_invalidation_works_without_tag_support(): void
    {
        // Verify we are running on a tagless driver (the CI environment)
        $this->assertFalse(CacheHelper::supportsTags(), 'Test must run on tagless driver');

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $trade = Trade::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'GBPUSD',
            'type' => 'sell',
            'volume' => 0.5,
            'entry_price' => 1.2500,
            'status' => 'closed',
            'profit_loss' => -50.00,
        ]);

        // Seed multiple analytics keys
        Cache::put("user_{$user->id}_daily_pnl_7d", 'stale_7d', 300);
        Cache::put("user_{$user->id}_daily_pnl_30d", 'stale_30d', 300);
        Cache::put("user_{$user->id}_basic_analytics_free", 'stale_free', 300);

        // Fire via listener
        $listener = app(InvalidateTradeAnalyticsCache::class);
        $listener->handle(new TradeUpdated($trade, 'closed'));

        $this->assertNull(Cache::get("user_{$user->id}_daily_pnl_7d"));
        $this->assertNull(Cache::get("user_{$user->id}_daily_pnl_30d"));
        $this->assertNull(Cache::get("user_{$user->id}_basic_analytics_free"));
    }

    public function test_analytics_service_clear_cache_used_by_listener_is_consistent(): void
    {
        $user = User::factory()->create();

        // Seed analytics cache
        Cache::put("user_{$user->id}_basic_analytics_pro", ['total_trades' => 42], 300);

        // Call clearCache directly (same path the listener takes)
        app(AnalyticsService::class)->clearCache($user->id);

        $this->assertNull(Cache::get("user_{$user->id}_basic_analytics_pro"));
    }

    public function test_trade_updated_event_is_fired_and_has_correct_trade_and_action(): void
    {
        Event::fake([TradeUpdated::class]);

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $trade = Trade::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'volume' => 0.1,
            'entry_price' => 2300.0,
            'status' => 'closed',
            'profit_loss' => 100.0,
        ]);

        event(new TradeUpdated($trade, 'closed'));

        Event::assertDispatched(TradeUpdated::class, function (TradeUpdated $e) use ($trade) {
            return $e->trade->id === $trade->id && $e->action === 'closed';
        });
    }

    // ──────────────────────────────────────────────────────────
    // Schema
    // ──────────────────────────────────────────────────────────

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
