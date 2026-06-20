<?php

namespace App\Services;

use App\Services\CryptoProvider\CoinGeckoProvider;
use App\Services\CryptoProvider\OkxProvider;
use App\Services\MetalProvider\GoldApiProvider;
use App\Services\StockProvider\YahooFinanceProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MarketPriceService
{
    /**
     * Cache duration in seconds for live prices.
     * Setting this to 3-5 seconds ensures "real-time" feels but prevents API hammering.
     */
    protected const CACHE_DURATION = 5;

    /**
     * Get live prices for a set of symbols and type.
     */
    public function getCachedPrices(string $type, array $symbols): array
    {
        if (empty($symbols)) {
            return [];
        }

        // Sort symbols to ensure consistent cache key
        sort($symbols);
        $cacheKey = "market_prices:{$type}:".md5(implode(',', $symbols));

        return Cache::remember($cacheKey, self::CACHE_DURATION, function () use ($type, $symbols) {
            try {
                return $this->fetchFromProvider($type, $symbols);
            } catch (\Exception $e) {
                Log::error('MarketPriceService: Provider error', [
                    'error' => $e->getMessage(),
                    'type' => $type,
                    'symbols' => $symbols,
                ]);

                return [];
            }
        });
    }

    /**
     * Internal logic to fetch from the appropriate provider.
     */
    protected function fetchFromProvider(string $type, array $symbols): array
    {
        switch ($type) {
            case 'crypto':
                $provider = new OkxProvider;
                $rates = $provider->getLatestRates($symbols);

                if (empty($rates)) {
                    $fallback = new CoinGeckoProvider;
                    $rates = $fallback->getLatestRates($symbols);
                }

                return $this->normalizeRates($rates);

            case 'stock':
            case 'commodity':
                $provider = new YahooFinanceProvider;
                $data = ($type === 'stock')
                    ? $provider->getLatestRates($symbols)
                    : $provider->getCommodityPrices($symbols);

                return $data;

            case 'metal':
                $provider = new GoldApiProvider;
                $rates = $provider->getLatestPrices($symbols);

                if (empty($rates)) {
                    $yahooProvider = new YahooFinanceProvider;
                    $rates = $yahooProvider->getLatestRates($symbols);
                }

                return $this->normalizeRates($rates);

            case 'forex':
                $provider = new YahooFinanceProvider;

                return $provider->getLatestRates($symbols);

            default:
                return [];
        }
    }

    /**
     * Normalize rates to consistent format.
     */
    protected function normalizeRates(array $rates): array
    {
        foreach ($rates as $sym => $val) {
            if (is_numeric($val)) {
                $rates[$sym] = ['price' => (float) $val, 'change' => 0];
            }
        }

        return $rates;
    }
}
