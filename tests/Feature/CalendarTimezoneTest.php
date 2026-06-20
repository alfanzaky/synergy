<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Focused regression tests for CalendarService timezone and date-basis correctness.
 *
 * These tests verify:
 *  1. Events are grouped by the portfolio display timezone, not UTC.
 *  2. opened_at basis → entry date; closed_at basis → realized PnL date.
 *  3. DashboardController uses the portfolio display timezone for "today".
 */
class CalendarTimezoneTest extends TestCase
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

    // ─────────────────────────────────────────────────────────────────────────
    // Test 1: calendar groups by display timezone, not UTC
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * A trade's UTC date and Jakarta date may differ across midnight.
     *
     * Scenario:
     *   opened_at = 2026-06-01 15:00 UTC → 2026-06-01 22:00 WIB  (still June 1)
     *   closed_at = 2026-06-01 17:05 UTC → 2026-06-02 00:05 WIB  (already June 2)
     *
     * opened_at basis  → event on 2026-06-01 (WIB entry date)
     * closed_at basis  → event on 2026-06-02 (WIB close date)
     *
     * Both are different from the raw UTC closed_at date when the service used to
     * silently ignore the display timezone boundary.
     */
    public function test_calendar_groups_by_display_timezone_correctly(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::create([
            'user_id' => $user->id,
            'name' => 'TZ Test Portfolio',
            'is_default' => true,
            'balance' => 10000,
            'currency' => 'USD',
            'connection_type' => 'manual',
            'display_timezone' => 'Asia/Jakarta', // UTC+7
        ]);

        // opened_at: UTC 15:00 June 1 → WIB 22:00 June 1  (UTC date == WIB date here)
        // closed_at: UTC 17:05 June 1 → WIB 00:05 June 2  (UTC date != WIB date → the boundary bug)
        $openedAtUtc = Carbon::create(2026, 6, 1, 15, 0, 0, 'UTC');
        $closedAtUtc = Carbon::create(2026, 6, 1, 17, 5, 0, 'UTC');

        Trade::withoutEvents(function () use ($user, $portfolio, $openedAtUtc, $closedAtUtc) {
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'XAUUSD',
                'type' => 'buy',
                'volume' => 1.0,
                'entry_price' => 3000.0,
                'exit_price' => 3010.0,
                'status' => 'closed',
                'profit_loss' => 100.00,
                'opened_at' => $openedAtUtc,
                'closed_at' => $closedAtUtc,
            ]);
        });

        $service = app(CalendarService::class);

        // opened_at basis: 15:00 UTC = 22:00 WIB → still June 1
        $entryEvents = $service->getEvents($user->id, $portfolio->id, 'opened_at');
        $this->assertCount(1, $entryEvents);
        $this->assertEquals('2026-06-01', $entryEvents[0]['start'],
            'opened_at basis must use the Jakarta date of the entry (June 1), not the UTC close date');
        $this->assertEquals('opened_at', $entryEvents[0]['extendedProps']['date_basis']);
        $this->assertEquals('Asia/Jakarta', $entryEvents[0]['extendedProps']['display_timezone']);

        // closed_at basis: 17:05 UTC = 00:05 WIB → crosses midnight → June 2
        $closedEvents = $service->getEvents($user->id, $portfolio->id, 'closed_at');
        $this->assertCount(1, $closedEvents);
        $this->assertEquals('2026-06-02', $closedEvents[0]['start'],
            'closed_at basis must use the Jakarta date of the close (June 2), not the UTC date (June 1)');
        $this->assertEquals('closed_at', $closedEvents[0]['extendedProps']['date_basis']);
        $this->assertEquals('Asia/Jakarta', $closedEvents[0]['extendedProps']['display_timezone']);
    }


    // ─────────────────────────────────────────────────────────────────────────
    // Test 2: entry-date basis vs realized-date basis differ at midnight
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * A trade opened Friday WIB and closed Saturday WIB (crosses midnight):
     *  - opened_at basis → event on Friday
     *  - closed_at basis → event on Saturday
     *
     * This is the exact scenario the user described ("trade opened Friday but
     * closed after midnight should show on Friday in entry-date mode").
     */
    public function test_calendar_entry_date_vs_realized_date_basis(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::create([
            'user_id' => $user->id,
            'name' => 'Basis Test Portfolio',
            'is_default' => true,
            'balance' => 10000,
            'currency' => 'USD',
            'connection_type' => 'manual',
            'display_timezone' => 'Asia/Jakarta', // UTC+7
        ]);

        // Friday WIB = 2026-06-12; opened at 23:30 WIB = 16:30 UTC on the same Friday.
        // Closed at 00:30 Saturday WIB = 2026-06-13 00:30 WIB = 2026-06-12 17:30 UTC.
        $fridayOpen = Carbon::create(2026, 6, 12, 16, 30, 0, 'UTC'); // Fri 23:30 WIB
        $saturdayClose = Carbon::create(2026, 6, 12, 17, 30, 0, 'UTC'); // Sat 00:30 WIB

        Trade::withoutEvents(function () use ($user, $portfolio, $fridayOpen, $saturdayClose) {
            Trade::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'symbol' => 'EURUSD',
                'type' => 'sell',
                'volume' => 1.0,
                'entry_price' => 1.1200,
                'exit_price' => 1.1180,
                'status' => 'closed',
                'profit_loss' => 20.00,
                'opened_at' => $fridayOpen,
                'closed_at' => $saturdayClose,
            ]);
        });

        $service = app(CalendarService::class);

        // opened_at basis → Friday WIB
        $entryEvents = $service->getEvents($user->id, $portfolio->id, 'opened_at');
        $this->assertCount(1, $entryEvents);
        $this->assertEquals('2026-06-12', $entryEvents[0]['start'],
            'Entry-date mode must place the trade on Friday WIB (the day it was opened)');

        // closed_at basis → Saturday WIB
        $realizedEvents = $service->getEvents($user->id, $portfolio->id, 'closed_at');
        $this->assertCount(1, $realizedEvents);
        $this->assertEquals('2026-06-13', $realizedEvents[0]['start'],
            'Realized-date mode must place the trade on Saturday WIB (the day it was closed)');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Test 3: DashboardController uses portfolio display timezone for "today"
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * When the server clock is 2026-06-16 17:30 UTC and the portfolio display
     * timezone is Asia/Jakarta (UTC+7), "today" is 2026-06-17 in Jakarta.
     *
     * The dashboard must report needs_daily_review = false when a daily_note
     * entry exists for 2026-06-17 — it must NOT look for a June 16 entry.
     */
    public function test_dashboard_daily_review_uses_portfolio_display_timezone(): void
    {
        // Freeze time at 17:30 UTC = 00:30 next day in Jakarta
        Carbon::setTestNow(Carbon::create(2026, 6, 16, 17, 30, 0, 'UTC'));

        $user = User::factory()->create();
        $portfolio = Portfolio::create([
            'user_id' => $user->id,
            'name' => 'TZ Daily Review Portfolio',
            'is_default' => true,
            'balance' => 10000,
            'currency' => 'USD',
            'connection_type' => 'manual',
            'display_timezone' => 'Asia/Jakarta', // UTC+7 → 00:30 = next day
            'last_sync_at' => null,
            'last_sync_error' => null,
            'mt5_sync_status' => null,
        ]);

        // Create daily note for Jakarta "today" = 2026-06-17
        JournalEntry::create([
            'user_id' => $user->id,
            'type' => 'daily_note',
            'title' => 'Jakarta Daily Note',
            'entry_date' => '2026-06-17', // This is "today" in Jakarta, but "tomorrow" in UTC
        ]);

        $this->actingAs($user);
        $response = $this->get(route('dashboard', ['portfolio_id' => $portfolio->id]));

        $response->assertStatus(200);
        $componentProps = $response->original->getData()['page']['props'];

        $this->assertArrayHasKey('journalWorkflow', $componentProps);
        $this->assertFalse(
            $componentProps['journalWorkflow']['needs_daily_review'],
            'Dashboard must detect the June-17 daily_note as "today" when using Asia/Jakarta display timezone'
        );

        Carbon::setTestNow(); // Reset frozen time
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Schema helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function createTestSchema(): void
    {
        Schema::dropIfExists('portfolio_financial_snapshots');
        Schema::dropIfExists('broker_transactions');
        Schema::dropIfExists('journal_entries');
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
            $table->string('mt5_sync_status')->nullable();
            // display_timezone is the key column being tested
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
            $table->string('setup_type')->nullable();
            $table->string('session')->nullable();
            $table->json('mistake_tags')->nullable();
            $table->unsignedTinyInteger('discipline_score')->nullable();
            $table->boolean('followed_plan')->nullable();
            $table->boolean('respected_risk')->nullable();
            $table->boolean('overtraded')->default(false);
            $table->boolean('revenge_traded')->default(false);
            $table->decimal('net_pnl', 15, 2)->nullable();
            $table->unsignedInteger('total_trades')->nullable();
            $table->text('lesson')->nullable();
            $table->text('tomorrow_focus')->nullable();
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
