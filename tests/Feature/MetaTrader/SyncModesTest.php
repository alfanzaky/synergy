<?php

namespace Tests\Feature\MetaTrader;

use App\Jobs\BootstrapSyncJob;
use App\Jobs\LiveSyncJob;
use App\Jobs\SymbolSpecsSyncJob;
use App\Models\Mt5RawEvent;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Services\MetaTrader\BootstrapSyncService;
use App\Services\MetaTrader\SymbolSpecsSyncService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SyncModesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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

    public function test_bootstrap_batches_are_not_coalesced_or_dropped(): void
    {
        Queue::fake();

        $portfolio = $this->makePortfolio();

        $this->postJson(route('webhook.mt5'), [
            'type' => 'bootstrap_history_batch',
            'session_id' => 'boot-1',
            'batch_number' => 1,
            'total_batches' => 2,
            'history' => [$this->deal('OPEN-1', 'buy', 'in', 0, 'EURUSD', 'POS-1')],
        ], ['X-Webhook-Token' => $portfolio->webhook_token])->assertOk();

        $this->postJson(route('webhook.mt5'), [
            'type' => 'bootstrap_history_batch',
            'session_id' => 'boot-1',
            'batch_number' => 2,
            'total_batches' => 2,
            'is_last' => true,
            'history' => [$this->deal('CLOSE-1', 'sell', 'out', 125, 'EURUSD', 'POS-1')],
        ], ['X-Webhook-Token' => $portfolio->webhook_token])->assertOk();

        Queue::assertPushed(BootstrapSyncJob::class, 2);
        Queue::assertNotPushed(LiveSyncJob::class);
        Queue::assertNotPushed(SymbolSpecsSyncJob::class);

        $this->assertDatabaseCount('mt5_raw_events', 2);
    }

    public function test_opening_deal_in_batch_one_and_closing_deal_in_batch_two_reconstructs_trade(): void
    {
        $portfolio = $this->makePortfolio();
        $service = app(BootstrapSyncService::class);

        $service->process(Mt5RawEvent::create([
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => 1001,
            'event_type' => 'bootstrap_history_batch',
            'payload' => [
                'type' => 'bootstrap_history_batch',
                'session_id' => 'boot-cross-batch',
                'batch_number' => 1,
                'total_batches' => 2,
                'history' => [$this->deal('OPEN-XAU', 'buy', 'in', 0, 'XAUUSD.m', 'POS-XAU', 2350.25)],
            ],
            'broker_timestamp_ms' => 1,
        ]));

        $service->process(Mt5RawEvent::create([
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => 1002,
            'event_type' => 'bootstrap_history_batch',
            'payload' => [
                'type' => 'bootstrap_history_batch',
                'session_id' => 'boot-cross-batch',
                'batch_number' => 2,
                'total_batches' => 2,
                'is_last' => true,
                'history' => [$this->deal('CLOSE-XAU', 'sell', 'out', 500, 'XAUUSD.m', 'POS-XAU', 2360.25)],
            ],
            'broker_timestamp_ms' => 2,
        ]));

        $trade = Trade::where('portfolio_id', $portfolio->id)->where('mt5_deal_ticket', 'CLOSE-XAU')->firstOrFail();

        $this->assertSame('closed', $trade->status->value);
        $this->assertSame('XAUUSD.M', $trade->symbol);
        $this->assertEquals('2350.25000000', $trade->entry_price);
        $this->assertEquals('2360.25000000', $trade->exit_price);
        $this->assertEquals('500.00', $trade->profit_loss);
        $this->assertDatabaseHas('mt5_sync_sessions', [
            'portfolio_id' => $portfolio->id,
            'mode' => 'bootstrap',
            'status' => 'completed',
            'last_batch_number' => 2,
        ]);
    }

    public function test_bootstrap_deposit_and_withdrawal_deals_create_broker_transactions_and_ledger_entries(): void
    {
        $portfolio = $this->makePortfolio();

        app(BootstrapSyncService::class)->process(Mt5RawEvent::create([
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => 2001,
            'event_type' => 'bootstrap_history_batch',
            'payload' => [
                'type' => 'bootstrap_history_batch',
                'session_id' => 'boot-cash',
                'batch_number' => 1,
                'total_batches' => 1,
                'is_last' => true,
                'history' => [
                    ['ticket' => 'DEP-1', 'type' => 'balance', 'profit' => 1000, 'comment' => 'Deposit', 'time' => time()],
                    ['ticket' => 'WD-1', 'type' => 'balance', 'profit' => -200, 'comment' => 'Withdrawal', 'time' => time()],
                ],
            ],
            'broker_timestamp_ms' => 3,
        ]));

        $this->assertDatabaseHas('broker_transactions', [
            'portfolio_id' => $portfolio->id,
            'external_id' => 'DEP-1',
            'type' => 'deposit',
            'amount' => '1000.00',
        ]);
        $this->assertDatabaseHas('broker_transactions', [
            'portfolio_id' => $portfolio->id,
            'external_id' => 'WD-1',
            'type' => 'withdrawal',
            'amount' => '200.00',
        ]);
        $this->assertDatabaseHas('balance_ledger_entries', [
            'portfolio_id' => $portfolio->id,
            'source' => 'mt5',
            'delta' => '1000.00',
        ]);
        $this->assertDatabaseHas('balance_ledger_entries', [
            'portfolio_id' => $portfolio->id,
            'source' => 'mt5',
            'delta' => '-200.00',
        ]);
    }

    public function test_live_sync_is_lightweight_and_requests_missing_symbol_specs(): void
    {
        Queue::fake();

        $portfolio = $this->makePortfolio();

        $response = $this->postJson(route('webhook.mt5'), [
            'type' => 'live_sync',
            'broker_sequence' => 3001,
            'account' => ['login' => '123456', 'server' => 'Demo-Server', 'balance' => 1000],
            'positions' => [
                ['ticket' => 'POS-MISSING-SPEC', 'symbol' => 'XAUUSD.m'],
            ],
            'history' => [],
        ], ['X-Webhook-Token' => $portfolio->webhook_token]);

        $response->assertOk()
            ->assertJson([
                'mode' => 'live_sync',
                'queued' => true,
                'request_symbol_specs' => ['XAUUSD.M'],
            ]);

        Queue::assertPushed(LiveSyncJob::class);
        Queue::assertNotPushed(BootstrapSyncJob::class);
    }

    public function test_symbol_specs_sync_stores_specs_without_creating_trades(): void
    {
        $portfolio = $this->makePortfolio(['broker_server' => 'Demo-Server']);

        app(SymbolSpecsSyncService::class)->process(Mt5RawEvent::create([
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => 4001,
            'event_type' => 'symbol_specs',
            'payload' => [
                'type' => 'symbol_specs',
                'session_id' => 'spec-1',
                'symbol_specs' => [[
                    'symbol' => 'XAUUSD.m',
                    'digits' => 2,
                    'point' => 0.01,
                    'contract_size' => 100,
                    'tick_size' => 0.01,
                    'tick_value' => 1,
                    'volume_min' => 0.01,
                    'volume_max' => 100,
                    'volume_step' => 0.01,
                    'profit_currency' => 'USD',
                    'margin_currency' => 'USD',
                    'base_currency' => 'XAU',
                    'quote_currency' => 'USD',
                    'trade_calc_mode' => 'CFD',
                ]],
            ],
            'broker_timestamp_ms' => 4,
        ]));

        $this->assertDatabaseHas('symbol_specs', [
            'portfolio_id' => $portfolio->id,
            'broker_server' => 'Demo-Server',
            'symbol_key' => 'XAUUSD.M',
            'canonical_symbol' => 'XAUUSD',
            'source' => 'mt5',
        ]);
        $this->assertDatabaseCount('trades', 0);
    }

    private function makePortfolio(array $overrides = []): Portfolio
    {
        $user = User::factory()->create();

        return Portfolio::factory()->for($user)->create(array_merge([
            'connection_type' => 'manual',
            'broker_platform' => 'mt5',
            'connection_status' => 'pending_bootstrap',
            'mt5_sync_status' => 'pending_bootstrap',
            'symbol_specs_status' => 'pending',
            'webhook_token' => 'sync-mode-token-'.uniqid(),
            'broker_timezone' => 0,
        ], $overrides));
    }

    private function deal(
        string $ticket,
        string $type,
        string $entry,
        float $profit,
        string $symbol,
        string $positionId,
        float $price = 1.1000,
    ): array {
        return [
            'ticket' => $ticket,
            'type' => $type,
            'entry' => $entry,
            'profit' => $profit,
            'swap' => 0,
            'commission' => 0,
            'price' => $price,
            'volume' => 1.0,
            'symbol' => $symbol,
            'position_id' => $positionId,
            'time' => time(),
        ];
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('mt5_staged_deals');
        Schema::dropIfExists('mt5_sync_sessions');
        Schema::dropIfExists('mt5_raw_events');
        Schema::dropIfExists('balance_ledger_entries');
        Schema::dropIfExists('portfolio_financial_snapshots');
        Schema::dropIfExists('broker_transactions');
        Schema::dropIfExists('symbol_specs');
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
            $table->string('mt5_sync_status')->default('pending_bootstrap');
            $table->string('symbol_specs_status')->default('pending');
            $table->timestamp('last_sync_at')->nullable();
            $table->string('last_synced_deal_ticket')->nullable();
            $table->timestamp('last_synced_deal_time')->nullable();
            $table->text('last_sync_error')->nullable();
            $table->string('webhook_token', 64)->nullable()->unique();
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
            $table->string('symbol', 50);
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
            $table->unique(['portfolio_id', 'mt5_deal_ticket']);
        });

        Schema::create('broker_transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->string('external_id')->unique();
            $table->string('type');
            $table->decimal('amount', 15, 2);
            $table->string('comment')->nullable();
            $table->timestamp('transacted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('balance_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('portfolio_id');
            $table->unsignedBigInteger('trade_id')->nullable();
            $table->decimal('delta', 15, 2);
            $table->decimal('balance_before', 15, 2)->nullable();
            $table->decimal('balance_after', 15, 2)->nullable();
            $table->string('source', 30);
            $table->string('note', 500)->nullable();
            $table->string('warning', 500)->nullable();
            $table->timestamp('occurred_at')->nullable();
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

        Schema::create('mt5_raw_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->unsignedBigInteger('broker_sequence');
            // VARCHAR(64) — must fit the longest known event name: 'bootstrap_history_batch' (23 chars)
            $table->string('event_type', 64);
            $table->json('payload');
            $table->unsignedBigInteger('broker_timestamp_ms')->default(0);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['portfolio_id', 'broker_sequence']);
        });

        Schema::create('mt5_sync_sessions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->string('external_session_id')->nullable();
            $table->string('account_login')->nullable();
            $table->string('server')->nullable();
            $table->string('mode');
            $table->string('status')->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('last_batch_number')->nullable();
            $table->unsignedInteger('total_batches')->nullable();
            $table->text('last_error')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('mt5_staged_deals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->unsignedBigInteger('mt5_sync_session_id')->nullable();
            $table->string('account_login')->nullable();
            $table->string('server')->nullable();
            $table->string('position_id');
            $table->string('deal_ticket');
            $table->string('entry')->nullable();
            $table->timestamp('deal_time')->nullable();
            $table->json('payload');
            $table->timestamps();
            $table->unique(['portfolio_id', 'position_id', 'deal_ticket']);
        });

        Schema::create('symbol_specs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id')->nullable();
            $table->unsignedBigInteger('portfolio_scope')->default(0);
            $table->string('broker_server')->nullable();
            $table->string('symbol_original', 50);
            $table->string('symbol_key', 50);
            $table->string('canonical_symbol', 50);
            $table->decimal('contract_size', 20, 8);
            $table->decimal('tick_size', 20, 8);
            $table->decimal('tick_value', 20, 8);
            $table->decimal('volume_min', 20, 8)->nullable();
            $table->decimal('volume_max', 20, 8)->nullable();
            $table->decimal('volume_step', 20, 8)->nullable();
            $table->decimal('point', 20, 8)->nullable();
            $table->integer('digits')->nullable();
            $table->string('profit_currency', 10)->nullable();
            $table->string('margin_currency', 10)->nullable();
            $table->string('base_currency', 10)->nullable();
            $table->string('quote_currency', 10)->nullable();
            $table->string('trade_calc_mode')->nullable();
            $table->json('raw_payload')->nullable();
            $table->string('source')->default('manual');
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->unique(['portfolio_scope', 'symbol_key']);
        });
    }
}
