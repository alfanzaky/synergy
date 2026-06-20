<?php

namespace Tests\Feature\MetaTrader;

use App\Events\MT5DataStreamed;
use App\Events\PortfolioFinancialSnapshotUpdated;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * MT5EventContractTest
 *
 * Locks down the current broadcast channel and payload contracts for both
 * MT5DataStreamed and PortfolioFinancialSnapshotUpdated. Any refactor that
 * accidentally changes channel names, event names, or payload keys will
 * be caught here immediately.
 */
class MT5EventContractTest extends TestCase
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
    // MT5DataStreamed
    // ──────────────────────────────────────────────────────────

    #[DataProvider('mt5DataTypes')]
    public function test_mt5_data_streamed_broadcasts_on_partitioned_channel(string $type): void
    {
        $portfolioId = 42;
        $event = new MT5DataStreamed($portfolioId, $type, ['key' => 'value']);

        $channels = $event->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertEquals(
            "private-portfolio-{$portfolioId}-{$type}",
            $channels[0]->name
        );
    }

    public function test_mt5_data_streamed_broadcast_name_is_mt5_updated(): void
    {
        $event = new MT5DataStreamed(1, 'account', []);

        $this->assertEquals('mt5.updated', $event->broadcastAs());
    }

    public function test_mt5_data_streamed_payload_has_type_and_payload_keys(): void
    {
        $payload = ['balance' => 1000.00, 'equity' => 1050.00];
        $event = new MT5DataStreamed(1, 'account', $payload);

        $broadcastWith = $event->broadcastWith();

        $this->assertArrayHasKey('type', $broadcastWith);
        $this->assertArrayHasKey('payload', $broadcastWith);
        $this->assertEquals('account', $broadcastWith['type']);
        $this->assertEquals($payload, $broadcastWith['payload']);
    }

    #[DataProvider('mt5DataTypes')]
    public function test_mt5_data_streamed_payload_type_matches_constructor_type(string $type): void
    {
        $event = new MT5DataStreamed(1, $type, []);

        $this->assertEquals($type, $event->broadcastWith()['type']);
    }

    // ──────────────────────────────────────────────────────────
    // PortfolioFinancialSnapshotUpdated
    // ──────────────────────────────────────────────────────────

    public function test_financial_snapshot_broadcasts_on_portfolio_channel(): void
    {
        $portfolio = $this->makePortfolio();
        $event = new PortfolioFinancialSnapshotUpdated($portfolio, 1000.00, 1050.00, time(), 'mt5');

        $channels = $event->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertEquals(
            "private-portfolio-{$portfolio->id}",
            $channels[0]->name
        );
    }

    public function test_financial_snapshot_broadcast_name_is_financial_snapshot(): void
    {
        $portfolio = $this->makePortfolio();
        $event = new PortfolioFinancialSnapshotUpdated($portfolio, 0, 0, time(), 'mt5');

        $this->assertEquals('financial.snapshot', $event->broadcastAs());
    }

    public function test_financial_snapshot_payload_has_expected_keys(): void
    {
        $portfolio = $this->makePortfolio();
        $balance = 2500.00;
        $equity = 2600.00;
        $timestamp = time();
        $source = 'mt5';
        $brokerSeq = 7;

        $event = new PortfolioFinancialSnapshotUpdated($portfolio, $balance, $equity, $timestamp, $source, $brokerSeq);
        $payload = $event->broadcastWith();

        $this->assertArrayHasKey('portfolio_id', $payload);
        $this->assertArrayHasKey('balance', $payload);
        $this->assertArrayHasKey('equity', $payload);
        $this->assertArrayHasKey('timestamp', $payload);
        $this->assertArrayHasKey('source', $payload);
        $this->assertArrayHasKey('broker_sequence', $payload);

        $this->assertEquals($portfolio->id, $payload['portfolio_id']);
        $this->assertEquals($balance, $payload['balance']);
        $this->assertEquals($equity, $payload['equity']);
        $this->assertEquals($timestamp, $payload['timestamp']);
        $this->assertEquals($source, $payload['source']);
        $this->assertEquals($brokerSeq, $payload['broker_sequence']);
    }

    public function test_financial_snapshot_implements_should_broadcast_not_now(): void
    {
        $this->assertNotContains(
            ShouldBroadcastNow::class,
            class_implements(PortfolioFinancialSnapshotUpdated::class)
        );

        $this->assertContains(
            ShouldBroadcast::class,
            class_implements(PortfolioFinancialSnapshotUpdated::class)
        );
    }

    // ──────────────────────────────────────────────────────────
    // Data providers
    // ──────────────────────────────────────────────────────────

    /**
     * @return array<string, array{string}>
     */
    public static function mt5DataTypes(): array
    {
        return [
            'account type' => ['account'],
            'trades type' => ['trades'],
            'prices type' => ['prices'],
        ];
    }

    // ──────────────────────────────────────────────────────────
    // helpers
    // ──────────────────────────────────────────────────────────

    private function makePortfolio(): Portfolio
    {
        $user = User::factory()->create();

        return Portfolio::factory()->for($user)->create();
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('portfolio_financial_snapshots');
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
