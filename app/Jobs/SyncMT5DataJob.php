<?php

namespace App\Jobs;

use App\Helpers\CacheHelper;
use App\Models\Mt5RawEvent;
use App\Models\Portfolio;
use App\Services\MetaTrader\SyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SyncMT5DataJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maksimal 3 kali percobaan: 1 percobaan pertama + 2 retry.
     * Setelah semua gagal, failed() dipanggil untuk cleanup.
     */
    public int $tries = 3;

    /**
     * Backoff bertahap (detik): retry ke-1 setelah 5s, ke-2 setelah 10s, ke-3 setelah 15s.
     * Total waktu maksimal job hidup: (3×60s timeout) + (5+10+15)s backoff + 60s grace = ~270s.
     * TTL cache 300s > 270s — payload selalu ada selama job masih bisa di-retry.
     *
     * @var int[]
     */
    public array $backoff = [5, 10, 15];

    /**
     * Cache key pattern: mt5_payload_{portfolioId}_{payloadId}
     * UUID per-webhook memastikan dua webhook yang masuk hampir bersamaan
     * tidak saling menimpa di cache (race condition mitigation).
     */
    public int $portfolioId;

    public string $payloadId;

    public function __construct(int $portfolioId, string $payloadId)
    {
        $this->portfolioId = $portfolioId;
        $this->payloadId = $payloadId;
    }

    /**
     * ID unik job untuk mencegah duplikasi concurrent per portfolio.
     *
     * Hanya satu SyncMT5DataJob per portfolioId yang dapat ada di queue
     * pada satu waktu. Jika job portfolio yang sama sudah ada di queue,
     * dispatch baru akan di-discard — ini acceptable untuk live sync karena:
     * 1. Job yang sudah ada di queue akan tetap diproses
     * 2. Setelah selesai, webhook MT5 berikutnya akan trigger job baru
     * 3. Untuk live data, state terbaru (bukan setiap intermediate) yang penting
     */
    public function uniqueId(): string
    {
        return (string) $this->portfolioId;
    }

    /**
     * Kunci cache unik untuk job ini — centralised agar tidak ada typo antar metode.
     */
    private function cacheKey(): string
    {
        return "mt5_payload_{$this->portfolioId}_{$this->payloadId}";
    }

    /**
     * Kunci meta untuk ID payload terbaru yang diterima untuk portfolio ini.
     * Di-update oleh MetaTraderWebhookController setiap kali webhook masuk.
     */
    private function latestKey(): string
    {
        return "mt5_latest_ingested_payload_id_{$this->portfolioId}";
    }

    /**
     * Execute the job.
     *
     * Reads MT5 payload from the unique cache key, delegates to SyncService,
     * flushes dashboard cache, then removes payload entry (garbage collection).
     *
     * Cache miss: payload sudah expired (TTL 300s) atau sudah diproses — skip gracefully.
     * Exception: di-rethrow agar Laravel retry otomatis sesuai konfigurasi $backoff.
     * Setelah semua retry gagal, failed() dipanggil untuk cleanup final.
     */
    public function handle(SyncService $syncService): void
    {
        $cacheKey = $this->cacheKey();
        $cached = Cache::get($cacheKey);

        // ── Latest Wins Check ────────────────────────────────────────────────
        // Jika ada webhook baru masuk saat job ini masih di antrean,
        // kita coba ambil payload terbaru agar sinkronisasi selalu up-to-date.
        $latestId = Cache::get($this->latestKey());
        if ($latestId && $latestId !== $this->payloadId) {
            $latestKey = "mt5_payload_{$this->portfolioId}_{$latestId}";
            $latestCached = Cache::get($latestKey);

            if ($latestCached) {
                Log::info('SyncMT5DataJob: Coalescing - processing latest payload instead of current', [
                    'original_payload_id' => $this->payloadId,
                    'latest_payload_id' => $latestId,
                ]);

                // Bersihkan payload lama yang tidak terpakai
                Cache::forget($cacheKey);

                // Beralih ke data terbaru
                $cached = $latestCached;
                $cacheKey = $latestKey;
            }
        }

        // Fail fast: jika payload tidak ada, tidak ada gunanya lanjut.
        // Bisa expired (TTL) atau sudah diproses oleh run sebelumnya.
        if (! $cached) {
            Log::warning('SyncMT5DataJob: Payload not found in cache or expired', [
                'portfolio_id' => $this->portfolioId,
                'payload_id' => $this->payloadId,
            ]);

            return;
        }

        try {
            $portfolio = Portfolio::find($this->portfolioId);

            if (! $portfolio) {
                // Portfolio dihapus setelah job di-dispatch — bersihkan cache langsung.
                Cache::forget($cacheKey);

                Log::warning('SyncMT5DataJob: Portfolio not found, payload removed from cache', [
                    'portfolio_id' => $this->portfolioId,
                    'payload_id' => $this->payloadId,
                ]);

                return;
            }

            $syncService->sync($portfolio, $cached['payload']);

            if (Schema::hasTable('mt5_raw_events')) {
                Mt5RawEvent::where('portfolio_id', $portfolio->id)
                    ->where('broker_sequence', $cached['payload']['broker_sequence'] ?? 0)
                    ->update(['processed_at' => now()]);
            }

            CacheHelper::flushTags(
                ['user_portfolio:'.$portfolio->user_id],
                ["dashboard_summary:{$portfolio->user_id}"]
            );

            // Hapus payload hanya setelah semua operasi di atas berhasil.
            // Jika sync() throw exception, payload tetap ada di cache untuk retry.
            Cache::forget($cacheKey);

            Log::info('SyncMT5DataJob: Completed and payload removed from cache', [
                'portfolio_id' => $portfolio->id,
                'user_id' => $portfolio->user_id,
                'payload_id' => $this->payloadId,
                'data_ts' => $cached['timestamp'] ?? null,
            ]);
        } catch (\Throwable $e) {
            // Re-throw agar Laravel queue retry otomatis sesuai $backoff.
            // Payload TIDAK dihapus dari cache — dibutuhkan untuk retry berikutnya.
            Log::error('SyncMT5DataJob: Processing failed, will retry', [
                'portfolio_id' => $this->portfolioId,
                'payload_id' => $this->payloadId,
                'attempt' => $this->attempts(),
                'exception' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            throw $e;
        }
    }

    /**
     * Dipanggil oleh Laravel setelah SEMUA upaya retry habis.
     *
     * Bersihkan payload dari cache untuk mencegah akumulasi orphan keys
     * yang tidak akan pernah diproses kembali.
     */
    public function failed(\Throwable $exception): void
    {
        $cacheKey = $this->cacheKey();

        if (Cache::has($cacheKey)) {
            Cache::forget($cacheKey);

            Log::warning('SyncMT5DataJob: All retries exhausted, payload removed from cache', [
                'portfolio_id' => $this->portfolioId,
                'payload_id' => $this->payloadId,
                'cache_key' => $cacheKey,
                'exception' => $exception->getMessage(),
            ]);
        } else {
            Log::error('SyncMT5DataJob: All retries exhausted, payload already missing from cache', [
                'portfolio_id' => $this->portfolioId,
                'payload_id' => $this->payloadId,
                'cache_key' => $cacheKey,
                'exception' => $exception->getMessage(),
            ]);
        }

        // Jika payload yang gagal ini adalah yang terbaru, hapus meta-key.
        // Ini mencegah job berikutnya ter-block karena meta-key menunjuk ke
        // payloadId yang sudah tidak akan pernah berhasil diproses.
        if (Cache::get($this->latestKey()) === $this->payloadId) {
            Cache::forget($this->latestKey());

            Log::warning('SyncMT5DataJob: Latest payload meta-key removed after permanent failure', [
                'portfolio_id' => $this->portfolioId,
                'payload_id' => $this->payloadId,
            ]);
        }

        if (Schema::hasColumn('portfolios', 'last_sync_error')) {
            Portfolio::whereKey($this->portfolioId)->update([
                'connection_status' => 'error',
                'last_sync_error' => $exception->getMessage(),
            ]);
        }
    }
}
