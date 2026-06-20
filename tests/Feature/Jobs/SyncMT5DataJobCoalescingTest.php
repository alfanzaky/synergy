<?php

namespace Tests\Feature\Jobs;

use App\Jobs\SyncMT5DataJob;
use App\Models\Portfolio;
use App\Models\User;
use App\Services\MetaTrader\SyncService;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class SyncMT5DataJobCoalescingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        config()->set('cache.default', 'array');

        $this->createSchema();
    }

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_job_is_unique_per_portfolio_until_processing(): void
    {
        $job = new SyncMT5DataJob(42, 'payload-123');

        $this->assertInstanceOf(ShouldBeUniqueUntilProcessing::class, $job);
        $this->assertSame('42', $job->uniqueId());
    }

    public function test_job_loads_latest_payload_and_discards_stale_cached_payload(): void
    {
        $portfolio = $this->createPortfolio();
        $stalePayloadId = 'payload-stale';
        $latestPayloadId = 'payload-latest';
        $stalePayload = ['positions' => [['ticket' => 1001]]];
        $latestPayload = ['positions' => [['ticket' => 2002]]];
        $staleCacheKey = $this->payloadCacheKey($portfolio->id, $stalePayloadId);
        $latestCacheKey = $this->payloadCacheKey($portfolio->id, $latestPayloadId);

        Cache::put($staleCacheKey, ['payload_id' => $stalePayloadId, 'payload' => $stalePayload], 300);
        Cache::put($latestCacheKey, ['payload_id' => $latestPayloadId, 'payload' => $latestPayload], 300);
        Cache::put($this->latestPayloadMetaKey($portfolio->id), $latestPayloadId, 300);

        $syncService = Mockery::mock(SyncService::class);
        $syncService
            ->shouldReceive('sync')
            ->once()
            ->with(
                Mockery::on(fn (Portfolio $resolved) => $resolved->is($portfolio)),
                $latestPayload
            )
            ->andReturnUsing(function () use ($staleCacheKey, $latestCacheKey): void {
                $this->assertNull(Cache::get($staleCacheKey));
                $this->assertNotNull(Cache::get($latestCacheKey));
            });

        $job = new SyncMT5DataJob($portfolio->id, $stalePayloadId);
        $job->handle($syncService);

        $this->assertNull(Cache::get($staleCacheKey));
        $this->assertNull(Cache::get($latestCacheKey));
    }

    public function test_job_delegates_to_sync_service_and_clears_payload_only_after_success(): void
    {
        $portfolio = $this->createPortfolio();
        $payloadId = 'payload-success';
        $payload = [
            'account' => ['balance' => 1500.25],
            'positions' => [],
            'history' => [],
        ];
        $cacheKey = $this->payloadCacheKey($portfolio->id, $payloadId);
        $dashboardKey = "dashboard_summary:{$portfolio->user_id}";

        Cache::put($cacheKey, ['payload_id' => $payloadId, 'payload' => $payload], 300);
        Cache::put($dashboardKey, ['cached' => true], 300);

        $syncService = Mockery::mock(SyncService::class);
        $syncService
            ->shouldReceive('sync')
            ->once()
            ->with(
                Mockery::on(fn (Portfolio $resolved) => $resolved->is($portfolio)),
                $payload
            )
            ->andReturnUsing(function () use ($cacheKey): void {
                $this->assertNotNull(Cache::get($cacheKey));
            });

        $job = new SyncMT5DataJob($portfolio->id, $payloadId);
        $job->handle($syncService);

        $this->assertNull(Cache::get($cacheKey));
        $this->assertNull(Cache::get($dashboardKey));
    }

    public function test_job_keeps_payload_and_cache_when_sync_fails(): void
    {
        $portfolio = $this->createPortfolio();
        $payloadId = 'payload-failure';
        $payload = ['positions' => [['ticket' => 3003]]];
        $cacheKey = $this->payloadCacheKey($portfolio->id, $payloadId);
        $dashboardKey = "dashboard_summary:{$portfolio->user_id}";

        Cache::put($cacheKey, ['payload_id' => $payloadId, 'payload' => $payload], 300);
        Cache::put($dashboardKey, ['cached' => true], 300);

        $syncService = Mockery::mock(SyncService::class);
        $syncService
            ->shouldReceive('sync')
            ->once()
            ->with(
                Mockery::on(fn (Portfolio $resolved) => $resolved->is($portfolio)),
                $payload
            )
            ->andThrow(new \RuntimeException('Sync failed'));

        $job = new SyncMT5DataJob($portfolio->id, $payloadId);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Sync failed');

        try {
            $job->handle($syncService);
        } finally {
            $this->assertNotNull(Cache::get($cacheKey));
            $this->assertSame(['cached' => true], Cache::get($dashboardKey));
        }
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('tier')->default('free');
            $table->rememberToken()->nullable();
            $table->timestamps();
        });

        Schema::create('portfolios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('balance', 15, 2)->default(10000);
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('equity', 15, 2)->nullable();
            $table->timestamp('equity_last_updated_at')->nullable();
            $table->string('currency', 3)->default('USD');
            $table->string('connection_type')->nullable();
            $table->string('broker_platform')->nullable();
            $table->string('meta_api_account_id')->nullable();
            $table->string('broker_server')->nullable();
            $table->string('connection_status')->default('disconnected');
            $table->timestamp('last_sync_at')->nullable();
            $table->string('broker_timezone')->default('UTC');
            $table->string('webhook_token')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    private function createPortfolio(): Portfolio
    {
        $user = User::factory()->create();

        return Portfolio::factory()->for($user)->create();
    }

    private function payloadCacheKey(int $portfolioId, string $payloadId): string
    {
        return "mt5_payload_{$portfolioId}_{$payloadId}";
    }

    private function latestPayloadMetaKey(int $portfolioId): string
    {
        return "mt5_latest_ingested_payload_id_{$portfolioId}";
    }
}
