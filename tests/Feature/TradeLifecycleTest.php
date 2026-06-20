<?php

namespace Tests\Feature;

use App\Enums\TradeStatus;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TradeLifecycleTest extends TestCase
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
    // UPDATE
    // ──────────────────────────────────────────────────────────

    public function test_user_can_update_their_own_open_trade(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $trade = $this->makeOpenTrade($user, $portfolio);

        $response = $this->actingAs($user)->put(route('trades.update', $trade), [
            'notes' => 'Updated notes for this trade.',
        ]);

        $response->assertRedirect(route('trades.index'));
        $this->assertDatabaseHas('trades', [
            'id' => $trade->id,
            'notes' => 'Updated notes for this trade.',
        ]);
    }

    public function test_user_cannot_update_another_users_trade(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $portfolio = Portfolio::factory()->for($owner)->create();
        $trade = $this->makeOpenTrade($owner, $portfolio);

        $response = $this->actingAs($intruder)->put(route('trades.update', $trade), [
            'notes' => 'Intruder update.',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('trades', [
            'id' => $trade->id,
            'notes' => 'Intruder update.',
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // CLOSE
    // ──────────────────────────────────────────────────────────

    public function test_user_can_close_their_own_open_trade(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['balance' => 1000.00]);
        $trade = $this->makeOpenTrade($user, $portfolio, ['entry_price' => 2000.00, 'type' => 'buy', 'volume' => 1.0]);

        $response = $this->actingAs($user)->post(route('trades.close', $trade), [
            'exit_price' => 2100.00,
        ]);

        $response->assertRedirect(route('trades.history'));
        $this->assertDatabaseHas('trades', [
            'id' => $trade->id,
            'status' => TradeStatus::CLOSED->value,
            'exit_price' => '2100.00000000',
        ]);
    }

    public function test_user_cannot_close_another_users_trade(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $portfolio = Portfolio::factory()->for($owner)->create();
        $trade = $this->makeOpenTrade($owner, $portfolio);

        $response = $this->actingAs($intruder)->post(route('trades.close', $trade), [
            'exit_price' => 2500.00,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('trades', [
            'id' => $trade->id,
            'status' => TradeStatus::OPEN->value,
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // DELETE
    // ──────────────────────────────────────────────────────────

    public function test_user_can_delete_their_own_open_trade(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $trade = $this->makeOpenTrade($user, $portfolio);

        $response = $this->actingAs($user)->delete(route('trades.destroy', $trade));

        $response->assertRedirect(route('trades.index'));
        $this->assertSoftDeleted('trades', ['id' => $trade->id]);
    }

    public function test_user_cannot_delete_another_users_trade(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $portfolio = Portfolio::factory()->for($owner)->create();
        $trade = $this->makeOpenTrade($owner, $portfolio);

        $response = $this->actingAs($intruder)->delete(route('trades.destroy', $trade));

        $response->assertForbidden();
        $this->assertDatabaseHas('trades', ['id' => $trade->id]);
    }

    // ──────────────────────────────────────────────────────────
    // helpers
    // ──────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOpenTrade(User $user, Portfolio $portfolio, array $overrides = []): Trade
    {
        return Trade::create(array_merge([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 0.1,
            'entry_price' => 1.0850,
            'status' => TradeStatus::OPEN,
            'opened_at' => now(),
        ], $overrides));
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('portfolio_financial_snapshots');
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
    }
}
