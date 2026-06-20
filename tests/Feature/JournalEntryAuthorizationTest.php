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

class JournalEntryAuthorizationTest extends TestCase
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

    public function test_owner_can_edit_update_and_delete_their_own_journal_entry(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->asDefault()->create(['user_id' => $user->id]);
        $tradeId = $this->createTradeRecord($user->id, $portfolio->id, [
            'symbol' => 'EURUSD',
            'status' => 'open',
            'opened_at' => '2026-05-15 09:00:00',
        ]);

        $journal = JournalEntry::create([
            'user_id' => $user->id,
            'trade_id' => $tradeId,
            'entry_date' => '2026-05-15',
            'title' => 'My journal entry',
            'content' => 'Original content',
        ]);

        $editResponse = $this->actingAs($user)->get(route('journal.edit', $journal));

        $editResponse->assertOk();
        $editResponse->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Edit')
            ->where('entry.data.id', $journal->id)
            ->where('entry.data.title', 'My journal entry')
            ->has('trades', 1)
            ->where('trades.0.id', $tradeId)
        );

        $updateResponse = $this->actingAs($user)->put(route('journal.update', $journal), [
            'entry_date' => '2026-05-16',
            'title' => 'Updated title',
            'content' => 'Updated content',
            'trade_id' => $tradeId,
        ]);

        $updateResponse->assertRedirect(route('journal.index'));

        $this->assertDatabaseHas('journal_entries', [
            'id' => $journal->id,
            'user_id' => $user->id,
            'trade_id' => $tradeId,
            'title' => 'Updated title',
            'content' => 'Updated content',
        ]);

        $this->assertSame('2026-05-16', $journal->fresh()->entry_date->format('Y-m-d'));

        $deleteResponse = $this->actingAs($user)->delete(route('journal.destroy', $journal));

        $deleteResponse->assertRedirect(route('journal.index'));

        $this->assertDatabaseMissing('journal_entries', [
            'id' => $journal->id,
        ]);
    }

    public function test_non_owner_cannot_edit_update_or_delete_another_users_journal_entry(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $ownerPortfolio = Portfolio::factory()->asDefault()->create(['user_id' => $owner->id]);
        Portfolio::factory()->asDefault()->create(['user_id' => $intruder->id]);

        $ownerTradeId = $this->createTradeRecord($owner->id, $ownerPortfolio->id, [
            'symbol' => 'XAUUSD',
            'status' => 'open',
            'opened_at' => '2026-05-15 10:00:00',
        ]);

        $journal = JournalEntry::create([
            'user_id' => $owner->id,
            'trade_id' => $ownerTradeId,
            'entry_date' => '2026-05-15',
            'title' => 'Owners journal entry',
            'content' => 'Do not let others change this.',
        ]);

        $this->actingAs($intruder)->get(route('journal.edit', $journal))->assertForbidden();

        $this->actingAs($intruder)->put(route('journal.update', $journal), [
            'entry_date' => '2026-05-18',
            'title' => 'Hacked title',
            'content' => 'Hacked content',
        ])->assertForbidden();

        $this->assertDatabaseHas('journal_entries', [
            'id' => $journal->id,
            'title' => 'Owners journal entry',
            'content' => 'Do not let others change this.',
        ]);

        $this->actingAs($intruder)->delete(route('journal.destroy', $journal))->assertForbidden();

        $this->assertDatabaseHas('journal_entries', [
            'id' => $journal->id,
        ]);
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
            $table->string('symbol', 20);
            $table->string('type', 10);
            $table->decimal('volume', 15, 8)->default(1);
            $table->decimal('entry_price', 15, 8)->default(1);
            $table->string('status', 10)->default('open');
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->softDeletes();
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
    }

    private function createTradeRecord(int $userId, int $portfolioId, array $overrides = []): int
    {
        return DB::table('trades')->insertGetId(array_merge([
            'user_id' => $userId,
            'portfolio_id' => $portfolioId,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1,
            'entry_price' => 1,
            'status' => 'open',
            'opened_at' => now(),
            'closed_at' => null,
            'deleted_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
