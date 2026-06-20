<?php

namespace Tests\Feature;

use App\Enums\DateRange;
use App\Models\JournalEntry;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Services\CalendarService;
use App\Services\MetaTrader\SyncService;
use App\Services\TimeMetricsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardMetricsFinalizationTest extends TestCase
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

    private function createBaseSetup(): array
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name' => 'Test MT5 Portfolio',
                'is_default' => true,
                'balance' => 10000,
                'currency' => 'USD',
                'connection_type' => 'broker',
                'connection_status' => 'connected',
                'last_sync_at' => now(),
                'last_sync_error' => null,
                'mt5_sync_status' => 'active',
                'broker_timezone' => 7,
                'broker_timezone_mode' => 'fixed_offset',
                'broker_timezone_offset' => 7,
            ]
        );

        return [$user, $portfolio];
    }

    /**
     * Test mt5Health prop is correctly returned in Inertia response.
     */
    public function test_dashboard_returns_mt5_health_prop(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        $this->actingAs($user);

        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);
        $componentProps = $response->original->getData()['page']['props'];

        $this->assertArrayHasKey('mt5Health', $componentProps);
        $this->assertEquals('online', $componentProps['mt5Health']['status']);
        $this->assertEquals('MT5 Online', $componentProps['mt5Health']['label']);
    }

    /**
     * Test TimeMetricsService is database-agnostic (works on SQLite) and correct.
     */
    public function test_time_metrics_service_correctness(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        // Seed some closed trades with different opened_at and closed_at.
        Trade::withoutEvents(function () use ($user, $portfolio) {
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'EURUSD',
                'type' => 'buy',
                'volume' => 1.0,
                'entry_price' => 1.1000,
                'exit_price' => 1.2000,
                'status' => 'closed',
                'profit_loss' => 100.00, // Win
                'opened_at' => \Carbon\Carbon::create(2026, 6, 1, 10, 0, 0, 'Asia/Jakarta')->setTimezone('UTC'), // Monday
                'closed_at' => \Carbon\Carbon::create(2026, 6, 1, 12, 0, 0, 'Asia/Jakarta')->setTimezone('UTC'), // Hold time = 2 hours
            ]);

            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'GBPUSD',
                'type' => 'sell',
                'volume' => 1.0,
                'entry_price' => 1.3000,
                'exit_price' => 1.2500,
                'status' => 'closed',
                'profit_loss' => -50.00, // Loss
                'opened_at' => \Carbon\Carbon::create(2026, 6, 2, 14, 0, 0, 'Asia/Jakarta')->setTimezone('UTC'), // Tuesday
                'closed_at' => \Carbon\Carbon::create(2026, 6, 2, 15, 30, 0, 'Asia/Jakarta')->setTimezone('UTC'), // Hold time = 1.5 hours
            ]);
        });

        $metrics = app(TimeMetricsService::class)->getTimeMetrics($user->id, $portfolio->id, DateRange::THIRTY_DAYS);

        // Verify hold times
        $this->assertEquals('2h 0m', $metrics['avgHoldTimeByResult'][0]['value']); // Wins (2h 0m)
        $this->assertEquals('1h 30m', $metrics['avgHoldTimeByResult'][1]['value']); // Losses (1h 30m)

        // Verify day of week
        // Monday (index 0) pnl should be 100
        $this->assertEquals(100.0, $metrics['dayOfWeek']['pnl'][0]);
        $this->assertEquals(1, $metrics['dayOfWeek']['trades'][0]);
        // Tuesday (index 1) pnl should be -50
        $this->assertEquals(-50.0, $metrics['dayOfWeek']['pnl'][1]);
        $this->assertEquals(1, $metrics['dayOfWeek']['trades'][1]);

        // Verify hour of day in broker time profile (fixed UTC+7)
        // Monday trade opened at 10:00 broker time -> index 10
        $this->assertEquals(100.0, $metrics['hourOfDay']['pnl'][10]);
        $this->assertEquals(1, $metrics['hourOfDay']['trades'][10]);
        // Tuesday trade opened at 14:00 broker time -> index 14
        $this->assertEquals(-50.0, $metrics['hourOfDay']['pnl'][14]);
        $this->assertEquals(1, $metrics['hourOfDay']['trades'][14]);
    }

    /**
     * Test CalendarService::getEvents returns win/loss count and daily review state.
     */
    public function test_calendar_service_returns_detailed_props(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        // Create daily review (daily_note) for 2026-06-01
        JournalEntry::create([
            'user_id' => $user->id,
            'type' => 'daily_note',
            'entry_date' => '2026-06-01',
            'title' => 'Daily Journal',
        ]);

        Trade::withoutEvents(function () use ($user, $portfolio) {
            // Trade on 2026-06-01
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'EURUSD',
                'type' => 'buy',
                'volume' => 1.0,
                'entry_price' => 1.1000,
                'exit_price' => 1.2000,
                'status' => 'closed',
                'profit_loss' => 100.00,
                'opened_at' => \Carbon\Carbon::create(2026, 6, 1, 10, 0, 0, 'Asia/Jakarta')->setTimezone('UTC'),
                'closed_at' => \Carbon\Carbon::create(2026, 6, 1, 12, 0, 0, 'Asia/Jakarta')->setTimezone('UTC'),
            ]);

            // Trade on 2026-06-02 (no daily note)
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'EURUSD',
                'type' => 'buy',
                'volume' => 1.0,
                'entry_price' => 1.1000,
                'exit_price' => 1.0500,
                'status' => 'closed',
                'profit_loss' => -50.00,
                'opened_at' => \Carbon\Carbon::create(2026, 6, 2, 10, 0, 0, 'Asia/Jakarta')->setTimezone('UTC'),
                'closed_at' => \Carbon\Carbon::create(2026, 6, 2, 12, 0, 0, 'Asia/Jakarta')->setTimezone('UTC'),
            ]);
        });

        $events = app(CalendarService::class)->getEvents($user->id, $portfolio->id);

        $this->assertCount(2, $events);

        // Find event for 2026-06-01
        $event1 = collect($events)->firstWhere('start', '2026-06-01');
        $this->assertNotNull($event1);
        $this->assertEquals(100.0, $event1['extendedProps']['pnl']);
        $this->assertEquals(1, $event1['extendedProps']['win_count']);
        $this->assertEquals(0, $event1['extendedProps']['loss_count']);
        $this->assertTrue($event1['extendedProps']['has_daily_note']);
        // New fields: date_basis and display_timezone must be present and correct.
        $this->assertEquals('opened_at', $event1['extendedProps']['date_basis']);
        $this->assertEquals('Asia/Jakarta', $event1['extendedProps']['display_timezone']);

        // Find event for 2026-06-02
        $event2 = collect($events)->firstWhere('start', '2026-06-02');
        $this->assertNotNull($event2);
        $this->assertEquals(-50.0, $event2['extendedProps']['pnl']);
        $this->assertEquals(0, $event2['extendedProps']['win_count']);
        $this->assertEquals(1, $event2['extendedProps']['loss_count']);
        $this->assertFalse($event2['extendedProps']['has_daily_note']);
        $this->assertEquals('opened_at', $event2['extendedProps']['date_basis']);
        $this->assertEquals('Asia/Jakarta', $event2['extendedProps']['display_timezone']);
    }

    /**
     * Test cache invalidation clears portfolio-scoped keys.
     */
    public function test_sync_clears_metrics_and_calendar_caches(): void
    {
        [$user, $portfolio] = $this->createBaseSetup();

        $metricsKey = "user_{$user->id}_time_metrics_p{$portfolio->id}";
        $calendarKey = "user_{$user->id}_calendar_events_{$portfolio->id}";

        Cache::put($metricsKey, ['cached' => true]);
        Cache::put($calendarKey, ['cached' => true]);

        app(SyncService::class)->sync($portfolio, [
            'positions' => [],
            'history' => [],
        ]);

        $this->assertNull(Cache::get($metricsKey));
        $this->assertNull(Cache::get($calendarKey));
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('portfolio_financial_snapshots');
        Schema::dropIfExists('broker_transactions');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('pending_orders');
        Schema::dropIfExists('trades');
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
            $table->string('mt5_sync_status')->nullable();
            // Required so CalendarService::resolveDisplayTimezone() can read the TZ correctly.
            $table->string('display_timezone')->default('Asia/Jakarta');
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
