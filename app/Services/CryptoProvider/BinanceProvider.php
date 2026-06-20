<?php

namespace App\Services\CryptoProvider;

use App\Contracts\CryptoProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BinanceProvider implements CryptoProviderInterface
{
    protected string $baseUrl = 'https://api.binance.com/api/v3';

    public function getLatestRates(array $symbols): array
    {
        try {
            // Binance usually needs symbols in JSON array for some endpoints,
            // but for simplicity we fetch individual tickers or use the ticker endpoint
            $results = [];

            // Limit check to avoid flooding
            if (count($symbols) > 50) {
                Log::warning('BinanceProvider: Too many symbols requested.');
            }

            foreach ($symbols as $symbol) {
                // Normalize symbol for Binance (e.g. BTCUSD -> BTCUSDT)
                $ticker = str_replace('USD', 'USDT', strtoupper($symbol));

                $response = Http::get("{$this->baseUrl}/ticker/price", ['symbol' => $ticker]);

                if ($response->successful()) {
                    $results[$symbol] = (float) $response->json()['price'];
                }
            }

            return $results;
        } catch (\Exception $e) {
            Log::error('BinanceProvider error', ['msg' => $e->getMessage()]);

            return [];
        }
    }
}
