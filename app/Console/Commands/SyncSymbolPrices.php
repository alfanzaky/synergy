<?php

namespace App\Console\Commands;

use App\Contracts\ForexProviderInterface;
use App\Models\Symbol;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncSymbolPrices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'symbols:sync-prices {--type=all}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync symbol prices from external APIs to database';

    /**
     * @var ForexProviderInterface
     */
    protected $forexProvider;

    /**
     * Create a new command instance.
     */
    public function __construct(ForexProviderInterface $forexProvider)
    {
        parent::__construct();
        $this->forexProvider = $forexProvider;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->option('type');
        $this->info("Starting symbol price sync (Type: {$type})...");

        $query = Symbol::where('is_active', true);

        // Filter berdasarkan tipe jika perlu
        if ($type === 'crypto') {
            $query->whereIn('source', ['coinlore', 'binance']);
        } elseif ($type === 'forex') {
            $query->where('source', 'exchangerate');
        } elseif ($type === 'metal') {
            $query->where('source', 'goldapi');
        }

        $symbols = $query->get();

        if ($symbols->isEmpty()) {
            $this->warn('No symbols to sync for this type.');

            return;
        }

        // Group by source
        $grouped = $symbols->groupBy('source');

        foreach ($grouped as $source => $sourceSymbols) {
            $this->info("Syncing from source: {$source}...");

            try {
                match ($source) {
                    'coinlore' => $this->syncCoinLore($sourceSymbols),
                    'goldapi' => $this->syncGoldApi($sourceSymbols),
                    'exchangerate' => $this->syncForexViaProvider($sourceSymbols),
                    'binance' => $this->syncBinance($sourceSymbols),
                    default => $this->warn("Source {$source} not supported yet.")
                };
            } catch (\Exception $e) {
                $this->error("Failed to sync {$source}: ".$e->getMessage());
                Log::error("Symbol Sync Error ({$source}): ".$e->getMessage());
            }
        }

        $this->info('Sync completed successfully.');
    }

    /**
     * Sync Forex using the modular provider
     */
    protected function syncForexViaProvider($symbols)
    {
        // Kumpulkan simbol target (misal EURUSD -> EUR)
        $targets = [];
        foreach ($symbols as $symbol) {
            $target = str_replace(['USD', '/', '-'], '', $symbol->symbol);
            if ($target) {
                $targets[] = $target;
            }
        }

        if (empty($targets)) {
            return;
        }

        $this->info('Requesting quotes for: '.implode(',', $targets));
        $rates = $this->forexProvider->getLatestRates('USD', $targets);

        if (empty($rates)) {
            $this->error('Failed to fetch rates from provider.');

            return;
        }

        foreach ($symbols as $symbol) {
            $target = str_replace(['USD', '/', '-'], '', $symbol->symbol);

            // Cek di quotes (biasanya formatnya USDEUR atau EUR)
            $rate = $rates["USD{$target}"] ?? $rates[$target] ?? null;

            if ($rate) {
                // Inversi jika simbol berakhiran USD (misal EURUSD)
                // Karena base kita adalah USD, maka rate yang didapat adalah USD/EUR (misal 0.92)
                // Untuk EURUSD kita butuh EUR/USD (1/0.92)
                if (str_ends_with($symbol->symbol, 'USD') && $rate != 0) {
                    $rate = 1 / $rate;
                }

                $symbol->update([
                    'price' => $rate,
                    'last_synced_at' => now(),
                ]);
                $this->line(" - Updated {$symbol->symbol}: {$rate}");
            } else {
                $this->warn(" - Could not find rate for {$symbol->symbol}");
            }
        }
    }
}
