<?php

namespace App\Services\StockProvider;

use App\Contracts\StockProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YahooFinanceProvider implements StockProviderInterface
{
    protected string $baseUrl = 'https://query1.finance.yahoo.com/v8/finance/chart/';

    protected array $symbolMap = [
        'OIL' => 'CL=F',
        'GAS' => 'NG=F',
        'GOLD' => 'GC=F',
        'SILVER' => 'SI=F',
        'XAUUSD' => 'GC=F',
        'XAGUSD' => 'SI=F',
        'NDX' => '^NDX',
        'DJI' => '^DJI',
        'SPX' => '^GSPC',
    ];

    /**
     * {@inheritDoc}
     */
    public function getLatestRates(array $symbols): array
    {
        $results = [];

        foreach ($symbols as $symbol) {
            $upper = strtoupper($symbol);
            $yahooSymbol = $this->symbolMap[$upper] ?? $upper;

            // Otomatis tambahkan =X untuk pasangan forex (biasanya 6 karakter seperti EURUSD)
            if (! isset($this->symbolMap[$upper]) && strlen($upper) === 6 && ! str_contains($upper, '=')) {
                $yahooSymbol = $upper.'=X';
            }

            try {
                $response = Http::get($this->baseUrl.$yahooSymbol);

                if ($response->successful()) {
                    $data = $response->json();
                    $meta = $data['chart']['result'][0]['meta'] ?? null;

                    if ($meta) {
                        $price = (float) ($meta['regularMarketPrice'] ?? 0);
                        $prevClose = (float) ($meta['previousClose'] ?? 0);
                        $change = ($prevClose > 0) ? (($price - $prevClose) / $prevClose) * 100 : 0;

                        if ($price > 0) {
                            $results[$upper] = [
                                'price' => $price,
                                'change' => $change,
                            ];
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::error("YahooFinanceProvider: Failed for {$yahooSymbol}", ['msg' => $e->getMessage()]);
            }
        }

        return $results;
    }

    /**
     * {@inheritDoc}
     */
    public function getCommodityPrices(array $symbols): array
    {
        return $this->getLatestRates($symbols);
    }
}
