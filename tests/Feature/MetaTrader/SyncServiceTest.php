<?php

namespace Tests\Feature\MetaTrader;

use App\Models\Portfolio;
use App\Models\User;
use App\Services\MetaTrader\AccountSyncService;
use App\Services\MetaTrader\HistorySyncService;
use App\Services\MetaTrader\PositionSyncService;
use App\Services\MetaTrader\SyncService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SyncServiceTest extends TestCase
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

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_sync_loads_a_fresh_portfolio_inside_transaction_delegates_in_order_and_flushes_cache_after_commit(): void
    {
        $portfolio = $this->makePortfolio();
        $stalePortfolio = $portfolio->fresh();
        $stalePortfolio->name = 'Unsaved local mutation';

        $payload = $this->fullPayload();
        $dashboardKey = $this->dashboardKeyFor($portfolio);
        $activeExternalIds = ['POS-100', 'POS-101'];
        $callOrder = [];

        Cache::put($dashboardKey, ['cached' => true], 300);

        $positionSync = Mockery::mock(PositionSyncService::class);
        $historySync = Mockery::mock(HistorySyncService::class);
        $accountSync = Mockery::mock(AccountSyncService::class);
        $pendingOrderSync = Mockery::mock(\App\Services\MetaTrader\PendingOrderSyncService::class);

        $accountSync
            ->shouldReceive('sync')
            ->once()
            ->with(
                Mockery::on(function (Portfolio $resolved) use ($portfolio, &$callOrder): bool {
                    $callOrder[] = 'account.sync';

                    $this->assertSame(1, DB::transactionLevel());
                    $this->assertSame($portfolio->id, $resolved->id);

                    return true;
                }),
                $payload
            );

        $positionSync
            ->shouldReceive('sync')
            ->once()
            ->with(
                Mockery::on(function (Portfolio $resolved) use ($portfolio, $stalePortfolio, &$callOrder): bool {
                    $callOrder[] = 'position.sync';

                    $this->assertSame(1, DB::transactionLevel());
                    $this->assertSame($portfolio->id, $resolved->id);
                    $this->assertSame('Primary MT5 Portfolio', $resolved->name);
                    $this->assertNotSame(spl_object_id($stalePortfolio), spl_object_id($resolved));

                    return true;
                }),
                $payload['positions'],
                Mockery::type('string')
            )
            ->andReturn($activeExternalIds);

        $pendingOrderSync
            ->shouldReceive('sync')
            ->once()
            ->with(
                Mockery::on(function (Portfolio $resolved) use ($portfolio, &$callOrder): bool {
                    $callOrder[] = 'pending_order.sync';
                    $this->assertSame(1, DB::transactionLevel());
                    $this->assertSame($portfolio->id, $resolved->id);
                    return true;
                }),
                $payload['orders'] ?? []
            );

        $historySync
            ->shouldReceive('sync')
            ->once()
            ->with(
                Mockery::on(function (Portfolio $resolved) use ($portfolio, &$callOrder): bool {
                    $callOrder[] = 'history.sync';

                    $this->assertSame(1, DB::transactionLevel());
                    $this->assertSame($portfolio->id, $resolved->id);

                    return true;
                }),
                $payload['history'],
                $activeExternalIds,
                Mockery::type('string')
            );

        $accountSync
            ->shouldReceive('broadcast')
            ->once()
            ->with(
                Mockery::on(function (Portfolio $resolved) use ($portfolio, &$callOrder, $dashboardKey): bool {
                    $callOrder[] = 'account.broadcast';

                    $this->assertSame(0, DB::transactionLevel());
                    $this->assertSame($portfolio->id, $resolved->id);
                    $this->assertSame(['cached' => true], Cache::get($dashboardKey));

                    return true;
                }),
                $payload
            );

        $positionSync
            ->shouldReceive('broadcast')
            ->once()
            ->with(
                Mockery::on(function (Portfolio $resolved) use ($portfolio, &$callOrder, $dashboardKey): bool {
                    $callOrder[] = 'position.broadcast';

                    $this->assertSame(0, DB::transactionLevel());
                    $this->assertSame($portfolio->id, $resolved->id);
                    $this->assertSame(['cached' => true], Cache::get($dashboardKey));

                    return true;
                }),
                $payload
            );

        $pendingOrderSync
            ->shouldReceive('broadcast')
            ->once()
            ->with(
                Mockery::on(function (Portfolio $resolved) use ($portfolio, &$callOrder, $dashboardKey): bool {
                    $callOrder[] = 'pending_order.broadcast';
                    $this->assertSame(0, DB::transactionLevel());
                    $this->assertSame($portfolio->id, $resolved->id);
                    return true;
                }),
                $payload
            );

        $service = new SyncService($accountSync, $positionSync, $historySync, $pendingOrderSync);
        $service->sync($stalePortfolio, $payload);

        $this->assertNull(Cache::get($dashboardKey));
        $this->assertSame([
            'account.sync',
            'position.sync',
            'pending_order.sync',
            'history.sync',
            'account.broadcast',
            'position.broadcast',
            'pending_order.broadcast',
        ], $callOrder);
    }

    public function test_sync_does_not_broadcast_or_flush_cache_when_transaction_rolls_back(): void
    {
        $portfolio = $this->makePortfolio();
        $payload = $this->fullPayload();
        $dashboardKey = $this->dashboardKeyFor($portfolio);

        Cache::put($dashboardKey, ['cached' => true], 300);

        $positionSync = Mockery::mock(PositionSyncService::class);
        $historySync = Mockery::mock(HistorySyncService::class);
        $accountSync = Mockery::mock(AccountSyncService::class);
        $pendingOrderSync = Mockery::mock(\App\Services\MetaTrader\PendingOrderSyncService::class);

        $accountSync
            ->shouldReceive('sync')
            ->once()
            ->andReturnUsing(function () {
                $this->assertSame(1, DB::transactionLevel());
            });

        $positionSync
            ->shouldReceive('sync')
            ->once()
            ->andReturnUsing(function () {
                $this->assertSame(1, DB::transactionLevel());

                return ['POS-100'];
            });

        $pendingOrderSync
            ->shouldReceive('sync')
            ->once();

        $historySync
            ->shouldReceive('sync')
            ->once()
            ->andReturnUsing(function () {
                $this->assertSame(1, DB::transactionLevel());

                throw new RuntimeException('History sync failed');
            });

        $accountSync->shouldNotReceive('broadcast');
        $positionSync->shouldNotReceive('broadcast');
        $pendingOrderSync->shouldNotReceive('broadcast');

        $service = new SyncService($accountSync, $positionSync, $historySync, $pendingOrderSync);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('History sync failed');

        try {
            $service->sync($portfolio, $payload);
        } finally {
            $this->assertSame(['cached' => true], Cache::get($dashboardKey));
        }
    }

    public function test_sync_retries_deadlocks_and_then_completes_successfully(): void
    {
        $portfolio = $this->makePortfolio();
        $payload = $this->fullPayload();
        $dashboardKey = $this->dashboardKeyFor($portfolio);
        $attempts = 0;

        Cache::put($dashboardKey, ['cached' => true], 300);

        $positionSync = Mockery::mock(PositionSyncService::class);
        $historySync = Mockery::mock(HistorySyncService::class);
        $accountSync = Mockery::mock(AccountSyncService::class);
        $pendingOrderSync = Mockery::mock(\App\Services\MetaTrader\PendingOrderSyncService::class);

        $accountSync
            ->shouldReceive('sync')
            ->twice()
            ->with(Mockery::type(Portfolio::class), $payload);

        $positionSync
            ->shouldReceive('sync')
            ->twice()
            ->andReturnUsing(function () use (&$attempts) {
                $attempts++;
                $this->assertSame(1, DB::transactionLevel());

                if ($attempts === 1) {
                    throw new RuntimeException('Deadlock found when trying to get lock');
                }

                return ['POS-100'];
            });

        $pendingOrderSync
            ->shouldReceive('sync')
            ->once();

        $historySync
            ->shouldReceive('sync')
            ->once()
            ->with(Mockery::type(Portfolio::class), $payload['history'], ['POS-100'], Mockery::type('string'));

        $accountSync
            ->shouldReceive('broadcast')
            ->once()
            ->with(Mockery::type(Portfolio::class), $payload);

        $positionSync
            ->shouldReceive('broadcast')
            ->once()
            ->with(Mockery::type(Portfolio::class), $payload);

        $pendingOrderSync
            ->shouldReceive('broadcast')
            ->once()
            ->with(Mockery::type(Portfolio::class), $payload);

        $service = new SyncService($accountSync, $positionSync, $historySync, $pendingOrderSync);
        $service->sync($portfolio, $payload);

        $this->assertSame(2, $attempts);
        $this->assertNull(Cache::get($dashboardKey));
    }

    public function test_sync_stops_after_five_deadlock_attempts_without_broadcasting_or_flushing_cache(): void
    {
        $portfolio = $this->makePortfolio();
        $payload = $this->fullPayload();
        $dashboardKey = $this->dashboardKeyFor($portfolio);
        $attempts = 0;

        Cache::put($dashboardKey, ['cached' => true], 300);

        $positionSync = Mockery::mock(PositionSyncService::class);
        $historySync = Mockery::mock(HistorySyncService::class);
        $accountSync = Mockery::mock(AccountSyncService::class);
        $pendingOrderSync = Mockery::mock(\App\Services\MetaTrader\PendingOrderSyncService::class);

        $accountSync
            ->shouldReceive('sync')
            ->times(5)
            ->with(Mockery::type(Portfolio::class), $payload);

        $positionSync
            ->shouldReceive('sync')
            ->times(5)
            ->andReturnUsing(function () use (&$attempts) {
                $attempts++;
                $this->assertSame(1, DB::transactionLevel());

                throw new RuntimeException('Deadlock found when trying to get lock');
            });

        $pendingOrderSync->shouldNotReceive('sync');
        $pendingOrderSync->shouldNotReceive('broadcast');
        $historySync->shouldNotReceive('sync');
        $accountSync->shouldNotReceive('broadcast');
        $positionSync->shouldNotReceive('broadcast');

        $service = new SyncService($accountSync, $positionSync, $historySync, $pendingOrderSync);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Deadlock found when trying to get lock');

        try {
            $service->sync($portfolio, $payload);
        } finally {
            $this->assertSame(5, $attempts);
            $this->assertSame(['cached' => true], Cache::get($dashboardKey));
        }
    }

    private function createTestSchema(): void
    {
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
            $table->string('display_timezone')->default('Asia/Jakarta');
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
    }

    private function makePortfolio(): Portfolio
    {
        $user = User::factory()->create();

        return Portfolio::factory()->for($user)->create([
            'name' => 'Primary MT5 Portfolio',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function fullPayload(): array
    {
        return [
            'positions' => [
                [
                    'ticket' => 'POS-100',
                    'symbol' => 'EURUSD',
                    'type' => 'buy',
                    'volume' => 0.1,
                ],
            ],
            'history' => [
                [
                    'ticket' => 'DEAL-200',
                    'position_id' => 'POS-099',
                    'type' => 'sell',
                    'entry' => 'out',
                    'symbol' => 'GBPUSD',
                ],
            ],
            'account' => [
                'balance' => 1250.55,
                'credit' => 10.0,
                'equity' => 1260.55,
            ],
            'broker_sequence' => 44,
            'broker_timestamp_ms' => 1715767777888,
        ];
    }

    private function dashboardKeyFor(Portfolio $portfolio): string
    {
        return "dashboard_summary:{$portfolio->user_id}";
    }
}
