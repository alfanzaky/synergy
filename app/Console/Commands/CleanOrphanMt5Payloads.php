<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class CleanOrphanMt5Payloads extends Command
{
    protected $signature = 'mt5:clean-orphans
                            {--dry-run : Tampilkan kunci yang akan dihapus tanpa benar-benar menghapusnya}';

    protected $description = 'Bersihkan kunci payload MT5 yatim piatu dari Redis cache yang melebihi batas waktu maksimal job.';

    /**
     * Batas waktu maksimal sebuah payload dianggap masih aktif (dalam detik):
     *   3 tries × 60s job timeout = 180s
     *   (5 + 10 + 15)s backoff    = 30s
     *   60s grace period          = 60s
     *   ─────────────────────────────
     *   Total                     = 270s (~4.5 menit)
     *
     * TTL cache adalah 300s — sweeper ini adalah failsafe untuk kasus edge
     * di mana TTL tidak ter-apply (misal: key diset tanpa TTL pada versi lama).
     */
    private const MAX_JOB_LIFETIME_SECONDS = 270;

    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $threshold = Carbon::now()->subSeconds(self::MAX_JOB_LIFETIME_SECONDS);

        $this->info('Memulai pembersihan payload MT5 yatim piatu...');
        $this->info("Threshold: payload sebelum {$threshold->toIso8601String()}");

        if ($isDryRun) {
            $this->warn('[DRY RUN] Tidak ada kunci yang akan dihapus.');
        }

        $deletedCount = 0;
        $scannedCount = 0;
        $cursor = '0';

        // Gunakan SCAN iteratif — tidak memblokir Redis server seperti KEYS *.
        // SCAN cursor 0 dengan COUNT 100 memproses ~100 key per iterasi.
        do {
            [$cursor, $keys] = Redis::scan($cursor, [
                'match' => 'laravel_cache:mt5_payload_*',
                'count' => 100,
            ]);

            foreach ($keys as $redisKey) {
                $scannedCount++;

                // Hapus prefix Redis agar sesuai dengan Cache facade key
                $cacheKey = str_replace('laravel_cache:', '', $redisKey);
                $payloadData = Cache::get($cacheKey);

                if (! $payloadData || ! isset($payloadData['timestamp'])) {
                    // Tidak valid atau tidak ada timestamp — biarkan TTL yang menangani
                    continue;
                }

                $payloadTimestamp = Carbon::parse($payloadData['timestamp']);

                if ($payloadTimestamp->lessThan($threshold)) {
                    if (! $isDryRun) {
                        Cache::forget($cacheKey);
                    }

                    $deletedCount++;

                    Log::info('mt5:clean-orphans: Payload yatim piatu ditemukan', [
                        'cache_key' => $cacheKey,
                        'timestamp' => $payloadTimestamp->toIso8601String(),
                        'age_seconds' => $payloadTimestamp->diffInSeconds(now()),
                        'dry_run' => $isDryRun,
                    ]);

                    $this->line(sprintf(
                        '[%s] %s (umur: %ds)',
                        $isDryRun ? 'DRY' : 'DEL',
                        $cacheKey,
                        $payloadTimestamp->diffInSeconds(now())
                    ));
                }
            }
        } while ($cursor !== '0');

        $action = $isDryRun ? 'ditemukan (dry run)' : 'dihapus';
        $summary = "{$deletedCount} kunci {$action} dari {$scannedCount} yang dipindai.";

        Log::info("mt5:clean-orphans: Selesai. {$summary}");
        $this->info($summary);

        return Command::SUCCESS;
    }
}
