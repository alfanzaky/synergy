<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class JournalCreateSelectedTradeTest extends TestCase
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

    public function test_journal_create_pins_selected_trade_even_when_it_is_outside_the_latest_fifty_closed_trades(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);

        $selectedTradeId = $this->createTradeRecord($user->id, $portfolio->id, [
            'symbol' => 'XAUUSD',
            'status' => 'closed',
            'opened_at' => now()->subDays(90),
            'closed_at' => now()->subDays(90)->addHour(),
        ]);

        foreach (range(1, 50) as $day) {
            $this->createTradeRecord($user->id, $portfolio->id, [
                'symbol' => 'EURUSD',
                'status' => 'closed',
                'opened_at' => now()->subDays($day),
                'closed_at' => now()->subDays($day)->addHour(),
            ]);
        }

        $response = $this->actingAs($user)->get(route('journal.create', ['trade_id' => $selectedTradeId]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Create')
            ->where('defaults.type', 'trade_review')
            ->where('defaults.trade_id', $selectedTradeId)
            ->has('trades', 50)
            ->where('trades.0.id', $selectedTradeId)
            ->where('trades.0.symbol', 'XAUUSD')
        );
    }

    public function test_journal_create_does_not_pin_another_users_selected_trade(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $otherPortfolio = Portfolio::factory()->create(['user_id' => $otherUser->id]);

        $ownTradeId = $this->createTradeRecord($user->id, $portfolio->id, [
            'symbol' => 'EURUSD',
            'status' => 'closed',
            'opened_at' => now()->subDay(),
            'closed_at' => now()->subDay()->addHour(),
        ]);

        $otherTradeId = $this->createTradeRecord($otherUser->id, $otherPortfolio->id, [
            'symbol' => 'XAUUSD',
            'status' => 'closed',
            'opened_at' => now()->subDays(2),
            'closed_at' => now()->subDays(2)->addHour(),
        ]);

        $response = $this->actingAs($user)->get(route('journal.create', ['trade_id' => $otherTradeId]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Create')
            ->where('defaults.type', 'trade_review')
            ->where('defaults.trade_id', null)
            ->has('trades', 1)
            ->where('trades.0.id', $ownTradeId)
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
            'exit_price' => 1.20000000,
            'status' => 'closed',
            'profit_loss' => 10,
            'swap' => 0,
            'commission' => 0,
            'opened_at' => now(),
            'closed_at' => now()->addHour(),
            'deleted_at' => null,
            'notes' => 'Trade fixture',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
