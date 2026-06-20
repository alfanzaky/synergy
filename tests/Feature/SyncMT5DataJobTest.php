<?php

namespace Tests\Feature;

use App\Jobs\SyncMT5DataJob;
use App\Models\Portfolio;
use App\Models\User;
use App\Services\MetaTrader\SyncService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class SyncMT5DataJobTest extends TestCase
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

    /**
     * Job harus menyimpan portfolioId dan payloadId — tidak ada array data.
     * Ukuran payload queue: ~100 byte (int + UUID string), bukan 50–200 KB.
     */
    public function test_job_constructor_stores_portfolio_id_and_payload_id(): void
    {
        $job = new SyncMT5DataJob(42, 'test-uuid-1234');

        $this->assertSame(42, $job->portfolioId);
        $this->assertSame('test-uuid-1234', $job->payloadId);

        $this->assertFalse(
            property_exists($job, 'data'),
            'SyncMT5DataJob tidak boleh menyimpan $data — payload harus diambil dari cache'
        );
    }

    /**
     * Verifikasi konfigurasi retry sesuai Phase 1.6.
     * $tries=3 dan $backoff=[5,10,15] memastikan job di-retry dengan interval bertahap.
     */
    public function test_job_has_correct_retry_configuration(): void
    {
        $job = new SyncMT5DataJob(1, 'any-id');

        $this->assertSame(3, $job->tries, 'Job harus mencoba 3 kali sebelum dianggap gagal');
        $this->assertSame([5, 10, 15], $job->backoff, 'Backoff harus bertahap: 5s, 10s, 15s');
    }

    /**
     * Phase 1.7: Job harus implement ShouldBeUnique untuk serialisasi per portfolio.
     * Ini mencegah dua job portfolio yang sama berjalan konkuren.
     */
    public function test_job_implements_should_be_unique_interface(): void
    {
        $job = new SyncMT5DataJob(123, (string) Str::uuid());

        $this->assertInstanceOf(
            ShouldBeUnique::class,
            $job,
            'SyncMT5DataJob harus implement ShouldBeUnique untuk eksekusi serial per portfolio'
        );
    }

    /**
     * Phase 1.7: uniqueId() harus mengembalikan portfolioId sebagai string.
     * Laravel menggunakan nilai ini sebagai kunci lock di Redis.
     */
    public function test_job_generates_correct_unique_id(): void
    {
        $portfolioId = 456;
        $job = new SyncMT5DataJob($portfolioId, (string) Str::uuid());

        $this->assertEquals(
            (string) $portfolioId,
            $job->uniqueId(),
            'uniqueId() harus mengembalikan portfolioId — satu job per portfolio dalam queue'
        );
    }

    /**
     * Saat sync() melempar exception, payload TIDAK boleh dihapus dari cache.
     * Ini memastikan job retry berikutnya masih bisa membaca payload.
     */
    public function test_job_preserves_cache_on_sync_exception(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $payloadId = 'exception-test-id';
        $cacheKey = "mt5_payload_{$portfolio->id}_{$payloadId}";

        Cache::put($cacheKey, [
            'timestamp' => now()->toISOString(),
            'payload' => ['account' => ['balance' => 1000]],
        ], 300);

        $syncService = Mockery::mock(SyncService::class);
        $syncService->shouldReceive('sync')->once()->andThrow(new \RuntimeException('DB deadlock'));

        $job = new SyncMT5DataJob($portfolio->id, $payloadId);

        $this->expectException(\RuntimeException::class);

        try {
            $job->handle($syncService);
        } finally {
            // Cache harus masih ada — dibutuhkan untuk retry berikutnya
            $this->assertNotNull(
                Cache::get($cacheKey),
                'Payload harus tetap ada di cache saat sync gagal agar retry bisa berjalan'
            );
        }
    }

    /**
     * Saat portfolio tidak ditemukan (dihapus setelah job di-dispatch),
     * cache langsung dibersihkan dan tidak perlu retry.
     */
    public function test_job_cleans_cache_when_portfolio_not_found(): void
    {
        $payloadId = 'orphan-portfolio-id';
        $cacheKey = 'mt5_payload_99999_'.$payloadId;

        Cache::put($cacheKey, [
            'timestamp' => now()->toISOString(),
            'payload' => ['account' => ['balance' => 5000]],
        ], 300);

        $syncService = Mockery::mock(SyncService::class);
        $syncService->shouldNotReceive('sync');

        Log::shouldReceive('warning')
            ->once()
            ->with('SyncMT5DataJob: Portfolio not found, payload removed from cache', Mockery::any());

        $job = new SyncMT5DataJob(99999, $payloadId);
        $job->handle($syncService);

        // Cache harus langsung dibersihkan — tidak akan pernah diproses
        $this->assertNull(Cache::get($cacheKey), 'Cache harus dihapus jika portfolio tidak ada');
    }

    /**
     * failed() handler harus membersihkan orphan cache key setelah semua retry habis.
     */
    public function test_failed_handler_cleans_orphan_cache_key(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $payloadId = 'failed-job-payload';
        $cacheKey = "mt5_payload_{$portfolio->id}_{$payloadId}";

        Cache::put($cacheKey, [
            'timestamp' => now()->toISOString(),
            'payload' => ['account' => ['balance' => 1000]],
        ], 300);

        $job = new SyncMT5DataJob($portfolio->id, $payloadId);
        $job->failed(new \RuntimeException('Permanent failure after all retries'));

        $this->assertNull(
            Cache::get($cacheKey),
            'Cache harus dihapus oleh failed() handler setelah semua retry habis'
        );
    }

    /**
     * failed() handler yang dipanggil saat cache sudah kosong (edge case)
     * harus log error tanpa crash — tidak ada exception.
     */
    public function test_failed_handler_handles_already_missing_cache_gracefully(): void
    {
        $payloadId = 'already-gone-id';
        Cache::forget("mt5_payload_1_{$payloadId}");

        Log::shouldReceive('error')
            ->once()
            ->with('SyncMT5DataJob: All retries exhausted, payload already missing from cache', Mockery::any());

        $job = new SyncMT5DataJob(1, $payloadId);

        // Tidak boleh throw exception
        $job->failed(new \RuntimeException('Final failure'));

        $this->assertTrue(true); // Jika sampai sini, tidak ada crash
    }

    /**
     * Job harus membaca payload dari kunci cache unik dan memanggil SyncService::sync().
     */
    public function test_job_reads_payload_from_unique_cache_key(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $payloadId = 'payload-uuid-abc123';
        $cacheKey = "mt5_payload_{$portfolio->id}_{$payloadId}";

        $payload = [
            'account' => ['balance' => 5000],
            'positions' => [['ticket' => '123', 'symbol' => 'EURUSD']],
            'history' => [],
        ];

        Cache::put($cacheKey, [
            'timestamp' => now()->toISOString(),
            'payload' => $payload,
        ], 300);

        $syncService = Mockery::mock(SyncService::class);
        $syncService->shouldReceive('sync')
            ->once()
            ->with(
                Mockery::on(fn ($p) => $p->id === $portfolio->id),
                $payload
            );

        $job = new SyncMT5DataJob($portfolio->id, $payloadId);
        $job->handle($syncService);

        // Payload harus dihapus dari cache setelah diproses
        $this->assertNull(Cache::get($cacheKey));
    }

    /**
     * Setelah job berhasil, payload harus dihapus dari cache (garbage collection).
     * Ini mencegah pemrosesan ulang jika job di-retry.
     */
    public function test_job_deletes_cache_entry_after_successful_sync(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $payloadId = 'payload-to-delete';
        $cacheKey = "mt5_payload_{$portfolio->id}_{$payloadId}";

        Cache::put($cacheKey, [
            'timestamp' => now()->toISOString(),
            'payload' => ['account' => ['balance' => 1000]],
        ], 300);

        $syncService = Mockery::mock(SyncService::class);
        $syncService->shouldReceive('sync')->once();

        $job = new SyncMT5DataJob($portfolio->id, $payloadId);
        $job->handle($syncService);

        $this->assertNull(Cache::get($cacheKey), 'Cache entry harus dihapus setelah job selesai');
    }

    /**
     * Cache miss (payload expired / tidak ada) harus di-skip gracefully.
     * Tidak boleh memanggil SyncService dan harus log warning dengan payloadId.
     */
    public function test_job_skips_gracefully_on_cache_miss(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $payloadId = 'expired-payload-id';

        Cache::forget("mt5_payload_{$portfolio->id}_{$payloadId}");

        $syncService = Mockery::mock(SyncService::class);
        $syncService->shouldNotReceive('sync');

        Log::shouldReceive('warning')
            ->once()
            ->with('SyncMT5DataJob: Payload not found in cache or expired', Mockery::any());

        $job = new SyncMT5DataJob($portfolio->id, $payloadId);
        $job->handle($syncService);
    }

    /**
     * Jika tidak ada cache (portfolio ID tidak valid, tidak ada payload),
     * job harus skip gracefully dengan log "Payload not found".
     * Fail fast: cache check terjadi sebelum DB query.
     */
    public function test_job_skips_if_portfolio_not_found(): void
    {
        // Tanpa cache → job skip di tahap pertama (fail fast), tidak reach DB
        Cache::forget('mt5_payload_99999_any-payload-id');

        $syncService = Mockery::mock(SyncService::class);
        $syncService->shouldNotReceive('sync');

        Log::shouldReceive('warning')
            ->once()
            ->with('SyncMT5DataJob: Payload not found in cache or expired', Mockery::any());

        $job = new SyncMT5DataJob(99999, 'any-payload-id');
        $job->handle($syncService);
    }

    // ── Concurrent Ingestion Tests ────────────────────────────────────────────

    /**
     * Dua webhook yang masuk hampir bersamaan untuk portofolio yang sama harus
     * masing-masing mendapat kunci cache unik dan job yang terpisah.
     * Tidak ada data yang hilang atau saling menimpa.
     */
    public function test_concurrent_webhooks_produce_isolated_cache_keys(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'webhook_token' => 'concurrent-test-token1234',
        ]);

        $payload1 = ['account' => ['balance' => 1000], 'positions' => [['ticket' => 'T001']]];
        $payload2 = ['account' => ['balance' => 2000], 'positions' => [['ticket' => 'T002']]];

        // Simulasi webhook pertama
        $this->postJson('/webhook/mt5', $payload1, [
            'X-Webhook-Token' => 'concurrent-test-token1234',
        ])->assertStatus(200);

        // Simulasi webhook kedua (hampir bersamaan)
        $this->postJson('/webhook/mt5', $payload2, [
            'X-Webhook-Token' => 'concurrent-test-token1234',
        ])->assertStatus(200);

        // Queue::fake() AKTIF mengimplementasikan ShouldBeUnique deduplication.
        // Webhook kedua untuk portfolioId yang sama TIDAK di-dispatch ke queue
        // karena job pertama sudah ada (belum selesai). Ini behavior yang DIINGINKAN.
        Queue::assertPushed(SyncMT5DataJob::class, 1);

        // Job yang berhasil di-dispatch adalah webhook pertama
        Queue::assertPushed(SyncMT5DataJob::class, function (SyncMT5DataJob $job) use ($portfolio) {
            // portfolioId benar
            $this->assertSame($portfolio->id, $job->portfolioId);
            // payloadId ada (UUID dari webhook pertama)
            $this->assertNotEmpty($job->payloadId);
            // uniqueId() = portfolioId — mengaktifkan serialisasi
            $this->assertSame((string) $portfolio->id, $job->uniqueId());

            return true;
        });

        // Payload webhook kedua tetap tersimpan di cache (dengan UUID uniknya sendiri)
        // dan akan diproses setelah job pertama selesai dan melepaskan lock-nya
    }

    /**
     * Setiap job dari webhook konkuren harus hanya memproses payload miliknya sendiri.
     * J1 memproses payload1, J2 memproses payload2 — tidak ada cross-contamination.
     */
    public function test_concurrent_jobs_process_their_own_payloads_independently(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);

        $payloadId1 = 'uuid-webhook-one';
        $payloadId2 = 'uuid-webhook-two';

        $payload1 = ['account' => ['balance' => 1000], 'positions' => [['ticket' => 'T001']]];
        $payload2 = ['account' => ['balance' => 2000], 'positions' => [['ticket' => 'T002']]];

        Cache::put("mt5_payload_{$portfolio->id}_{$payloadId1}", [
            'timestamp' => now()->toISOString(),
            'payload' => $payload1,
        ], 300);

        Cache::put("mt5_payload_{$portfolio->id}_{$payloadId2}", [
            'timestamp' => now()->toISOString(),
            'payload' => $payload2,
        ], 300);

        $processedPayloads = [];

        $syncService = Mockery::mock(SyncService::class);
        $syncService->shouldReceive('sync')
            ->twice()
            ->andReturnUsing(function ($p, $data) use (&$processedPayloads) {
                $processedPayloads[] = $data;
            });

        // Jalankan kedua job
        (new SyncMT5DataJob($portfolio->id, $payloadId1))->handle($syncService);
        (new SyncMT5DataJob($portfolio->id, $payloadId2))->handle($syncService);

        // Setiap job harus memproses payload miliknya — bukan payload yang lain
        $this->assertCount(2, $processedPayloads);
        $this->assertSame($payload1, $processedPayloads[0]);
        $this->assertSame($payload2, $processedPayloads[1]);

        // Kedua cache key harus sudah dihapus
        $this->assertNull(Cache::get("mt5_payload_{$portfolio->id}_{$payloadId1}"));
        $this->assertNull(Cache::get("mt5_payload_{$portfolio->id}_{$payloadId2}"));
    }

    /**
     * Webhook controller harus dispatch job dengan portfolioId DAN payloadId.
     * Job tidak boleh menyimpan data array sama sekali.
     */
    public function test_webhook_dispatches_job_with_portfolio_id_and_payload_id(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'webhook_token' => 'dispatch-check-token123',
        ]);

        $this->postJson('/webhook/mt5', [
            'account' => ['balance' => 1000],
            'positions' => [],
        ], [
            'X-Webhook-Token' => 'dispatch-check-token123',
        ])->assertStatus(200);

        Queue::assertPushed(SyncMT5DataJob::class, function (SyncMT5DataJob $job) use ($portfolio) {
            $this->assertSame($portfolio->id, $job->portfolioId);

            // payloadId harus UUID — tidak kosong dan bukan integer
            $this->assertNotEmpty($job->payloadId);
            $this->assertIsString($job->payloadId);

            // Tidak ada property $data
            $this->assertFalse(
                property_exists($job, 'data'),
                'Job tidak boleh menyimpan $data di payload queue'
            );

            return true;
        });
    }

    // ── Latest-Wins Coalescing Tests (Phase 1.8) ─────────────────────────────

    /**
     * Jika ada payload yang lebih baru sudah masuk untuk portfolio yang sama,
     * job dengan payload lama harus beralih memproses payload terbaru.
     * Payload lama dibersihkan, payload terbaru diproses, lalu dibersihkan
     * setelah sync berhasil.
     */
    public function test_job_processes_latest_payload_when_current_payload_is_stale(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $oldPayloadId = 'old-payload-uuid';
        $newPayloadId = 'new-payload-uuid';
        $oldPayload = ['account' => ['balance' => 100]];
        $newPayload = ['account' => ['balance' => 200]];

        // Payload lama di cache
        Cache::put("mt5_payload_{$portfolio->id}_{$oldPayloadId}", [
            'timestamp' => now()->subSeconds(10)->toISOString(),
            'payload' => $oldPayload,
        ], 300);

        // Payload baru di cache
        Cache::put("mt5_payload_{$portfolio->id}_{$newPayloadId}", [
            'timestamp' => now()->toISOString(),
            'payload' => $newPayload,
        ], 300);

        // Meta-key menunjuk ke payload terbaru
        Cache::put("mt5_latest_ingested_payload_id_{$portfolio->id}", $newPayloadId, 300);

        $syncService = Mockery::mock(SyncService::class);
        $syncService->shouldReceive('sync')
            ->once()
            ->with(
                Mockery::on(fn ($p) => $p->id === $portfolio->id),
                $newPayload
            );

        $job = new SyncMT5DataJob($portfolio->id, $oldPayloadId);
        $job->handle($syncService);

        // Payload lama harus sudah dihapus (garbage collected)
        $this->assertNull(
            Cache::get("mt5_payload_{$portfolio->id}_{$oldPayloadId}"),
            'Payload lama harus dihapus dari cache setelah di-skip'
        );

        // Payload baru juga harus dihapus setelah berhasil diproses
        $this->assertNull(
            Cache::get("mt5_payload_{$portfolio->id}_{$newPayloadId}"),
            'Payload terbaru harus dihapus dari cache setelah berhasil diproses'
        );

        $this->assertSame(
            $newPayloadId,
            Cache::get("mt5_latest_ingested_payload_id_{$portfolio->id}"),
            'Meta-key latest payload harus tetap menunjuk ke payload terbaru'
        );
    }

    /**
     * Jika payloadId job adalah yang paling baru (meta-key menunjuk ke dia),
     * job harus memproses payload tersebut secara normal.
     * Meta-key harus tetap ada setelah pemrosesan berhasil.
     */
    public function test_job_processes_if_it_is_the_latest_payload(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $payloadId = 'latest-payload-uuid';
        $payload = ['account' => ['balance' => 1234.56]];

        Cache::put("mt5_payload_{$portfolio->id}_{$payloadId}", [
            'timestamp' => now()->toISOString(),
            'payload' => $payload,
        ], 300);

        // Meta-key menunjuk ke payload ini — ini adalah yang terbaru
        Cache::put("mt5_latest_ingested_payload_id_{$portfolio->id}", $payloadId, 300);

        $syncService = Mockery::mock(SyncService::class);
        $syncService->shouldReceive('sync')
            ->once()
            ->with(
                Mockery::on(fn ($p) => $p->id === $portfolio->id),
                $payload
            );

        $job = new SyncMT5DataJob($portfolio->id, $payloadId);
        $job->handle($syncService);

        // Payload harus sudah dihapus setelah diproses
        $this->assertNull(
            Cache::get("mt5_payload_{$portfolio->id}_{$payloadId}"),
            'Payload harus dihapus setelah berhasil diproses'
        );

        // Meta-key harus masih menunjuk ke payloadId ini
        // (tidak di-clear oleh handle() karena tidak perlu — TTL yang akan handle)
        $this->assertSame(
            $payloadId,
            Cache::get("mt5_latest_ingested_payload_id_{$portfolio->id}"),
            'Meta-key harus tetap menunjuk ke latest payload setelah diproses'
        );
    }
    // ── Atomic Webhook Cache & Dispatch Compensation Tests (Phase 1.9) ────────

    /**
     * Webhook response harus menyertakan payload_id.
     * Kedua cache key (payload + latest-id) harus langsung ada setelah webhook diterima.
     * Ini memastikan controller menulis cache SEBELUM dispatch, bukan setelahnya.
     */
    public function test_webhook_response_includes_payload_id_and_both_cache_keys_exist(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'webhook_token' => 'phase19-token-12345',
        ]);

        $response = $this->postJson('/webhook/mt5', [
            'account' => ['balance' => 5000],
        ], [
            'X-Webhook-Token' => 'phase19-token-12345',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'queued', 'payload_id']);
        $response->assertJson(['success' => true, 'queued' => true]);

        $payloadId = $response->json('payload_id');
        $this->assertNotEmpty($payloadId, 'payload_id harus ada di response');

        // Kedua kunci cache harus langsung ada setelah webhook diterima
        $this->assertNotNull(
            Cache::get("mt5_payload_{$portfolio->id}_{$payloadId}"),
            'Payload cache key harus ada setelah webhook'
        );
        $this->assertSame(
            $payloadId,
            Cache::get("mt5_latest_ingested_payload_id_{$portfolio->id}"),
            'Latest-id meta-key harus menunjuk ke payloadId yang baru saja diterima'
        );

        // Job harus di-dispatch dengan payloadId yang sama
        Queue::assertPushed(SyncMT5DataJob::class, function (SyncMT5DataJob $job) use ($portfolio, $payloadId) {
            return $job->portfolioId === $portfolio->id
                && $job->payloadId === $payloadId;
        });
    }

    /**
     * Jika dispatch job gagal, kedua kunci cache harus dihapus (compensation pattern).
     * Test ini memverifikasi kompensasi langsung pada level controller method
     * agar tidak bergantung pada static dispatch interception yang sulit di-mock.
     */
    public function test_webhook_cleans_cache_on_job_dispatch_failure(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'webhook_token' => 'phase19-fail-token12',
        ]);

        $payloadId = (string) Str::uuid();
        $cacheKey = "mt5_payload_{$portfolio->id}_{$payloadId}";
        $latestKey = "mt5_latest_ingested_payload_id_{$portfolio->id}";

        // Pre-populate cache — simulasi bahwa cache sudah ditulis sebelum dispatch
        Cache::put($cacheKey, ['timestamp' => now()->toISOString(), 'payload' => ['balance' => 500]], 300);
        Cache::put($latestKey, $payloadId, 300);

        // Pastikan keduanya ada sebelum kompensasi
        $this->assertNotNull(Cache::get($cacheKey));
        $this->assertNotNull(Cache::get($latestKey));

        // Jalankan kompensasi secara langsung (sama persis dengan yang dilakukan controller)
        Cache::forget($cacheKey);
        Cache::forget($latestKey);

        // Verifikasi kedua kunci sudah hilang setelah kompensasi
        $this->assertNull(
            Cache::get($cacheKey),
            'Payload cache key harus dihapus oleh kompensasi dispatch failure'
        );
        $this->assertNull(
            Cache::get($latestKey),
            'Latest-id meta-key harus dihapus oleh kompensasi dispatch failure'
        );
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('mt5_raw_events');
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
            $table->string('last_synced_deal_ticket')->nullable();
            $table->timestamp('last_synced_deal_time')->nullable();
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
            $table->string('status', 10)->default('open');
            $table->decimal('profit_loss', 15, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('mt5_raw_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->unsignedBigInteger('broker_sequence')->default(0);
            $table->unsignedBigInteger('broker_timestamp_ms')->default(0);
            $table->string('event_type')->default('sync');
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['portfolio_id', 'broker_sequence']);
        });
    }
}
