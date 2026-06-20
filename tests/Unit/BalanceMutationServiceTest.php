<?php

namespace Tests\Unit;

use App\Enums\TradeStatus;
use App\Models\BrokerTransaction;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Services\BalanceMutationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BalanceMutationServiceTest extends TestCase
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

    public function test_apply_delta_increments_manual_portfolio_balance(): void
    {
        $portfolio = $this->makeManualPortfolio(['balance' => 1000.00]);
        $service = new BalanceMutationService;

        DB::transaction(function () use ($service, $portfolio) {
            $service->applyDelta($portfolio, 250.50);
        });

        $portfolio->refresh();
        $this->assertEquals('1250.50', $portfolio->balance);
    }

    public function test_apply_delta_decrements_manual_portfolio_balance_on_loss(): void
    {
        $portfolio = $this->makeManualPortfolio(['balance' => 1000.00]);
        $service = new BalanceMutationService;

        DB::transaction(function () use ($service, $portfolio) {
            $service->applyDelta($portfolio, -150.00);
        });

        $portfolio->refresh();
        $this->assertEquals('850.00', $portfolio->balance);
    }

    public function test_apply_delta_skips_broker_portfolio(): void
    {
        $portfolio = $this->makeManualPortfolio(['balance' => 5000.00, 'connection_type' => 'broker']);
        $service = new BalanceMutationService;

        DB::transaction(function () use ($service, $portfolio) {
            $service->applyDelta($portfolio, 500.00);
        });

        $portfolio->refresh();
        $this->assertEquals('5000.00', $portfolio->balance);
    }

    public function test_apply_delta_skips_when_delta_is_zero(): void
    {
        $portfolio = $this->makeManualPortfolio(['balance' => 2000.00]);
        $service = new BalanceMutationService;

        DB::transaction(function () use ($service, $portfolio) {
            $service->applyDelta($portfolio, 0.0);
        });

        $portfolio->refresh();
        // balance tidak berubah
        $this->assertEquals('2000.00', $portfolio->balance);
    }

    public function test_heal_recalculates_balance_from_sum_of_closed_trade_pnl(): void
    {
        $portfolio = $this->makeManualPortfolio(['balance' => 0.00]);

        Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1.0,
            'entry_price' => 1.1000,
            'status' => TradeStatus::CLOSED,
            'profit_loss' => 300.00,
        ]);

        Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'GBPUSD',
            'type' => 'sell',
            'volume' => 0.5,
            'entry_price' => 1.2500,
            'status' => TradeStatus::CLOSED,
            'profit_loss' => -120.50,
        ]);

        // Open trade — should NOT be counted in heal
        Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'volume' => 0.1,
            'entry_price' => 2350.00,
            'status' => TradeStatus::OPEN,
            'profit_loss' => 999.00,
        ]);

        $service = new BalanceMutationService;
        $service->heal($portfolio->id);

        $portfolio->refresh();
        // 300.00 + (-120.50) = 179.50
        $this->assertEquals('179.50', $portfolio->balance);
    }

    public function test_heal_skips_broker_portfolio(): void
    {
        $portfolio = $this->makeManualPortfolio([
            'balance' => 9999.00,
            'connection_type' => 'broker',
        ]);

        $service = new BalanceMutationService;
        $service->heal($portfolio->id);

        $portfolio->refresh();
        $this->assertEquals('9999.00', $portfolio->balance);
    }

    public function test_heal_adds_deposits_to_healed_balance(): void
    {
        $portfolio = $this->makeManualPortfolio(['balance' => 0.00]);

        Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1.0,
            'entry_price' => 1.1000,
            'status' => TradeStatus::CLOSED,
            'profit_loss' => 200.00,
        ]);

        BrokerTransaction::create([
            'portfolio_id' => $portfolio->id,
            'external_id' => 'dep-001',
            'type' => 'deposit',
            'amount' => 500.00,
            'transacted_at' => now(),
        ]);

        $service = new BalanceMutationService;
        $service->heal($portfolio->id);

        $portfolio->refresh();
        // 200.00 pnl + 500.00 deposit = 700.00
        $this->assertEquals('700.00', $portfolio->balance);
    }

    public function test_heal_subtracts_withdrawals_from_healed_balance(): void
    {
        $portfolio = $this->makeManualPortfolio(['balance' => 0.00]);

        Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'GBPUSD',
            'type' => 'buy',
            'volume' => 1.0,
            'entry_price' => 1.2500,
            'status' => TradeStatus::CLOSED,
            'profit_loss' => 400.00,
        ]);

        BrokerTransaction::create([
            'portfolio_id' => $portfolio->id,
            'external_id' => 'wd-001',
            'type' => 'withdrawal',
            'amount' => 150.00,
            'transacted_at' => now(),
        ]);

        $service = new BalanceMutationService;
        $service->heal($portfolio->id);

        $portfolio->refresh();
        // 400.00 pnl - 150.00 withdrawal = 250.00
        $this->assertEquals('250.00', $portfolio->balance);
    }

    public function test_heal_combines_trades_deposits_and_withdrawals(): void
    {
        $portfolio = $this->makeManualPortfolio(['balance' => 0.00]);

        // Closed trades: net 180.00
        Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'volume' => 0.5,
            'entry_price' => 2300.00,
            'status' => TradeStatus::CLOSED,
            'profit_loss' => 300.00,
        ]);
        Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'sell',
            'volume' => 1.0,
            'entry_price' => 1.1000,
            'status' => TradeStatus::CLOSED,
            'profit_loss' => -120.00,
        ]);

        // Deposits: 1000.00
        BrokerTransaction::create([
            'portfolio_id' => $portfolio->id,
            'external_id' => 'dep-101',
            'type' => 'deposit',
            'amount' => 1000.00,
            'transacted_at' => now(),
        ]);

        // Withdrawals: 200.00
        BrokerTransaction::create([
            'portfolio_id' => $portfolio->id,
            'external_id' => 'wd-101',
            'type' => 'withdrawal',
            'amount' => 200.00,
            'transacted_at' => now(),
        ]);

        $service = new BalanceMutationService;
        $service->heal($portfolio->id);

        $portfolio->refresh();
        // (300 - 120) + 1000 - 200 = 980.00
        $this->assertEquals('980.00', $portfolio->balance);
    }

    // ---------- helpers ----------

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeManualPortfolio(array $overrides = []): Portfolio
    {
        $user = User::factory()->create();

        return Portfolio::factory()->for($user)->create(array_merge([
            'connection_type' => 'manual',
            'balance' => 0.00,
        ], $overrides));
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('portfolio_financial_snapshots');
        Schema::dropIfExists('broker_transactions');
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
