<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class JournalIndexTest extends TestCase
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

    public function test_journal_index_shows_only_the_authenticated_users_entries_in_descending_order_with_ten_results_per_page(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        foreach (range(1, 11) as $day) {
            JournalEntry::create([
                'user_id' => $user->id,
                'entry_date' => sprintf('2026-05-%02d', $day),
                'title' => sprintf('Journal entry %02d', $day),
                'content' => sprintf('Content for entry %02d.', $day),
            ]);
        }

        JournalEntry::create([
            'user_id' => $otherUser->id,
            'entry_date' => '2026-05-12',
            'title' => 'Other user latest entry',
            'content' => 'Should never appear in this listing.',
        ]);

        $response = $this->actingAs($user)->get(route('journal.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->where('filters.search', null)
            ->where('filters.date_from', null)
            ->where('filters.date_to', null)
            ->where('filters.trade_id', null)
            ->where('filters.symbol', null)
            ->where('filters.type', null)
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 10)
                ->where('entries.data.0.user_id', $user->id)
                ->where('entries.data.0.title', 'Journal entry 11')
                ->where('entries.data.9.user_id', $user->id)
                ->where('entries.data.9.title', 'Journal entry 02')
                ->where('entries.meta.current_page', 1)
                ->where('entries.meta.per_page', 10)
                ->where('entries.meta.total', 11)
            )
        );
    }

    public function test_journal_index_search_filters_title_and_content_for_the_authenticated_user_only(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-15',
            'title' => 'Breakout setup review',
            'content' => 'Calm execution recap.',
        ]);

        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-14',
            'title' => 'Quiet session',
            'content' => 'Breakout held after the retest.',
        ]);

        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-13',
            'title' => 'Range day',
            'content' => 'No matching keyword here.',
        ]);

        JournalEntry::create([
            'user_id' => $otherUser->id,
            'entry_date' => '2026-05-16',
            'title' => 'Breakout from another account',
            'content' => 'Should stay hidden.',
        ]);

        $response = $this->actingAs($user)->get(route('journal.index', ['search' => 'Breakout']));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->where('filters.search', 'Breakout')
            ->where('filters.date_from', null)
            ->where('filters.date_to', null)
            ->where('filters.trade_id', null)
            ->where('filters.symbol', null)
            ->where('filters.type', null)
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 2)
                ->where('entries.data.0.user_id', $user->id)
                ->where('entries.data.0.title', 'Breakout setup review')
                ->where('entries.data.1.user_id', $user->id)
                ->where('entries.data.1.title', 'Quiet session')
                ->where('entries.meta.total', 2)
            )
        );
    }

    public function test_journal_index_filters_by_entry_date_range_for_the_authenticated_user_only(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-10',
            'title' => 'Outside lower bound',
            'content' => 'Should be excluded.',
        ]);

        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-15',
            'title' => 'Inside range',
            'content' => 'Should stay visible.',
        ]);

        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-20',
            'title' => 'Outside upper bound',
            'content' => 'Should be excluded.',
        ]);

        JournalEntry::create([
            'user_id' => $otherUser->id,
            'entry_date' => '2026-05-16',
            'title' => 'Other user in range',
            'content' => 'Should stay hidden.',
        ]);

        $response = $this->actingAs($user)->get(route('journal.index', [
            'date_from' => '2026-05-12',
            'date_to' => '2026-05-18',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->where('filters.search', null)
            ->where('filters.date_from', '2026-05-12')
            ->where('filters.date_to', '2026-05-18')
            ->where('filters.trade_id', null)
            ->where('filters.symbol', null)
            ->where('filters.type', null)
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.user_id', $user->id)
                ->where('entries.data.0.title', 'Inside range')
                ->where('entries.meta.total', 1)
            )
        );
    }

    public function test_journal_index_filters_by_trade_id_symbol_and_type_for_the_authenticated_user_only(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $otherPortfolio = Portfolio::factory()->create(['user_id' => $otherUser->id]);

        $buyEuroTradeId = $this->createTradeRecord($user->id, $portfolio->id, [
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'opened_at' => '2026-05-13 09:00:00',
        ]);

        $sellGoldTradeId = $this->createTradeRecord($user->id, $portfolio->id, [
            'symbol' => 'XAUUSD',
            'type' => 'sell',
            'opened_at' => '2026-05-14 09:00:00',
        ]);

        $buyGoldTradeId = $this->createTradeRecord($user->id, $portfolio->id, [
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'opened_at' => '2026-05-15 09:00:00',
        ]);

        $otherUserTradeId = $this->createTradeRecord($otherUser->id, $otherPortfolio->id, [
            'symbol' => 'XAUUSD',
            'type' => 'sell',
            'opened_at' => '2026-05-16 09:00:00',
        ]);

        JournalEntry::create([
            'user_id' => $user->id,
            'trade_id' => $buyEuroTradeId,
            'entry_date' => '2026-05-13',
            'title' => 'Buy euro entry',
            'content' => 'My EURUSD long review.',
        ]);

        JournalEntry::create([
            'user_id' => $user->id,
            'trade_id' => $sellGoldTradeId,
            'entry_date' => '2026-05-14',
            'title' => 'Sell gold entry',
            'content' => 'My XAUUSD short review.',
        ]);

        JournalEntry::create([
            'user_id' => $user->id,
            'trade_id' => $buyGoldTradeId,
            'entry_date' => '2026-05-15',
            'title' => 'Buy gold entry',
            'content' => 'My XAUUSD long review.',
        ]);

        JournalEntry::create([
            'user_id' => $otherUser->id,
            'trade_id' => $otherUserTradeId,
            'entry_date' => '2026-05-16',
            'title' => 'Other user gold entry',
            'content' => 'Should stay hidden from filters too.',
        ]);

        $byTradeResponse = $this->actingAs($user)->get(route('journal.index', [
            'trade_id' => $sellGoldTradeId,
        ]));

        $byTradeResponse->assertOk();
        $byTradeResponse->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->where('filters.trade_id', $sellGoldTradeId)
            ->where('filters.symbol', null)
            ->where('filters.type', null)
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.user_id', $user->id)
                ->where('entries.data.0.title', 'Sell gold entry')
                ->where('entries.meta.total', 1)
            )
        );

        $bySymbolResponse = $this->actingAs($user)->get(route('journal.index', [
            'symbol' => 'XAUUSD',
        ]));

        $bySymbolResponse->assertOk();
        $bySymbolResponse->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->where('filters.trade_id', null)
            ->where('filters.symbol', 'XAUUSD')
            ->where('filters.type', null)
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 2)
                ->where('entries.data.0.user_id', $user->id)
                ->where('entries.data.0.title', 'Buy gold entry')
                ->where('entries.data.1.user_id', $user->id)
                ->where('entries.data.1.title', 'Sell gold entry')
                ->where('entries.meta.total', 2)
            )
        );

        $byTypeResponse = $this->actingAs($user)->get(route('journal.index', [
            'type' => 'buy',
        ]));

        $byTypeResponse->assertOk();
        $byTypeResponse->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->where('filters.trade_id', null)
            ->where('filters.symbol', null)
            ->where('filters.type', 'buy')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 2)
                ->where('entries.data.0.user_id', $user->id)
                ->where('entries.data.0.title', 'Buy gold entry')
                ->where('entries.data.1.user_id', $user->id)
                ->where('entries.data.1.title', 'Buy euro entry')
                ->where('entries.meta.total', 2)
            )
        );
    }

    public function test_journal_index_paginated_response_preserves_filters_when_navigating_to_page_two(): void
    {
        $user = User::factory()->create();

        // Create 15 entries that all match the search term
        foreach (range(1, 15) as $i) {
            JournalEntry::create([
                'user_id'    => $user->id,
                'entry_date' => sprintf('2026-05-%02d', $i),
                'title'      => sprintf('Breakout review %02d', $i),
                'content'    => 'Breakout entry content.',
            ]);
        }

        // Page 2 with search filter active — should return the 5 older entries
        $response = $this->actingAs($user)->get(route('journal.index', [
            'search' => 'Breakout',
            'page'   => 2,
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->where('filters.search', 'Breakout')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 5)
                ->where('entries.meta.current_page', 2)
                ->where('entries.meta.per_page', 10)
                ->where('entries.meta.total', 15)
            )
        );
    }

    public function test_journal_create_trade_dropdown_only_includes_closed_trades(): void
    {
        $user      = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);

        // One closed trade
        $closedTradeId = $this->createTradeRecord($user->id, $portfolio->id, [
            'status'    => 'closed',
            'closed_at' => now()->subDay()->toDateTimeString(),
        ]);

        // One open trade — should NOT appear
        $this->createTradeRecord($user->id, $portfolio->id, [
            'status'    => 'open',
            'closed_at' => null,
        ]);

        $response = $this->actingAs($user)->get(route('journal.create'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Create')
            ->has('trades', 1)
            ->where('trades.0.id', $closedTradeId)
        );
    }

    public function test_journal_stats_with_no_discipline_scores_returns_null_avg_discipline_without_breaking_props(): void
    {
        $user = User::factory()->create();

        // Entry with no discipline_score
        JournalEntry::create([
            'user_id'         => $user->id,
            'entry_date'      => '2026-05-20',
            'title'           => 'Entry without discipline',
            'content'         => 'No score set.',
            'discipline_score' => null,
        ]);

        $response = $this->actingAs($user)->get(route('journal.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->where('stats.total_entries', 1)
                ->where('stats.avg_discipline', null)  // null — not "undefined/10"
                ->where('stats.top_mistake', '—')
            )
        );
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('trades');
        Schema::dropIfExists('portfolios');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token', 100)->nullable();
            $table->string('tier')->default('free');
            $table->timestamps();
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('trade_id')->nullable();
            $table->date('entry_date');
            $table->string('title');
            $table->text('content');
            $table->string('screenshot_path')->nullable();
            $table->string('type')->default('trade_review')->index();
            $table->string('setup_type')->nullable();
            $table->string('session')->nullable();
            $table->string('market_condition')->nullable();
            $table->string('emotion')->nullable();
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

        Schema::create('portfolios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->decimal('balance', 15, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('connection_type')->default('manual');
            $table->string('broker_platform')->nullable();
            $table->string('meta_api_account_id')->nullable();
            $table->string('broker_server')->nullable();
            $table->string('connection_status')->default('disconnected');
            $table->timestamp('last_sync_at')->nullable();
            $table->string('webhook_token', 32)->nullable();
            $table->tinyInteger('broker_timezone')->default(0);
            $table->string('broker_timezone_mode')->default('fixed_offset');
            $table->tinyInteger('broker_timezone_offset')->default(0);
            $table->string('broker_timezone_label')->nullable();
            $table->json('broker_timezone_config')->nullable();
            $table->timestamps();
        });

        Schema::create('trades', function (Blueprint $table) {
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
    }

    private function createTradeRecord(int $userId, int $portfolioId, array $overrides = []): int
    {
        return DB::table('trades')->insertGetId(array_merge([
            'user_id' => $userId,
            'portfolio_id' => $portfolioId,
            'external_id' => null,
            'mt5_deal_ticket' => null,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1.00000000,
            'entry_price' => 1.10000000,
            'sl' => null,
            'tp' => null,
            'exit_price' => null,
            'status' => 'open',
            'profit_loss' => null,
            'swap' => 0,
            'commission' => 0,
            'opened_at' => now(),
            'closed_at' => null,
            'deleted_at' => null,
            'notes' => 'Trade fixture',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
