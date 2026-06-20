<?php

namespace App\Console\Commands;

use App\Models\Portfolio;
use App\Services\BalanceMutationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class HealPortfolioBalance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * Contoh penggunaan:
     *   php artisan balance:heal              → heal semua portfolio manual
     *   php artisan balance:heal --id=5       → heal satu portfolio spesifik
     */
    protected $signature = 'balance:heal {--id= : ID portfolio spesifik yang akan di-heal}';

    /**
     * The console command description.
     */
    protected $description = 'Hitung ulang balance portfolio manual dari SUM closed trades (drift correction)';

    public function __construct(
        private readonly BalanceMutationService $balanceMutation,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * Command ini adalah "Healing Job" yang berjalan terjadwal (bukan on-demand
     * per request) untuk memperbaiki drift saldo yang mungkin terjadi akibat:
     *   - Floating point accumulation error
     *   - Bulk upsert via DB::table() yang bypass Observer
     *   - Edge case yang belum ter-cover oleh delta update
     *
     * Healing job menggunakan BalanceMutationService::heal() yang sudah
     * mengimplementasikan ShouldBeUnique-equivalent via two-phase locking
     * untuk mencegah overlap antar run scheduler.
     */
    public function handle(): int
    {
        $portfolioId = $this->option('id');

        if ($portfolioId) {
            return $this->healSingle((int) $portfolioId);
        }

        return $this->healAll();
    }

    /**
     * Heal satu portfolio berdasarkan ID.
     */
    private function healSingle(int $portfolioId): int
    {
        $this->info("Healing portfolio #{$portfolioId}...");

        try {
            $this->balanceMutation->heal($portfolioId);
            $this->info("✓ Portfolio #{$portfolioId} berhasil di-heal.");

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("✗ Gagal heal portfolio #{$portfolioId}: {$e->getMessage()}");
            Log::error('HealPortfolioBalance: gagal heal single', [
                'portfolio_id' => $portfolioId,
                'error' => $e->getMessage(),
            ]);

            return self::FAILURE;
        }
    }

    /**
     * Heal semua portfolio manual secara berurutan.
     *
     * Satu per satu (bukan paralel) untuk menghindari lock contention massal
     * pada peak traffic. Scheduler harus memastikan tidak ada overlap run
     * dengan withoutOverlapping().
     */
    private function healAll(): int
    {
        $portfolios = Portfolio::where('connection_type', 'manual')
            ->orWhereNull('connection_type')
            ->select('id', 'name')
            ->get();

        if ($portfolios->isEmpty()) {
            $this->info('Tidak ada portfolio manual yang perlu di-heal.');

            return self::SUCCESS;
        }

        $this->info("Healing {$portfolios->count()} portfolio manual...");
        $bar = $this->output->createProgressBar($portfolios->count());
        $bar->start();

        $failed = 0;

        foreach ($portfolios as $portfolio) {
            try {
                $this->balanceMutation->heal($portfolio->id);
            } catch (\Exception $e) {
                $failed++;
                Log::error('HealPortfolioBalance: gagal heal portfolio', [
                    'portfolio_id' => $portfolio->id,
                    'error' => $e->getMessage(),
                ]);
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        if ($failed > 0) {
            $this->warn("{$failed} portfolio gagal di-heal. Cek log untuk detail.");

            return self::FAILURE;
        }

        $this->info('Semua portfolio berhasil di-heal.');

        return self::SUCCESS;
    }
}
