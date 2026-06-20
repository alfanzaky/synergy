<?php

namespace App\Services\StockProvider;

use App\Contracts\StockProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MarketStackProvider implements StockProviderInterface
{
    protected ?string $apiKey;

    protected string $baseUrl = 'http://api.marketstack.com/v1';

    public function __construct()
    {
        $this->apiKey = env('MARKETSTACK_API_KEY');
    }

    public function getLatestRates(array $symbols): array
    {
        if (empty($this->apiKey)) {
            return [];
        }

        try {
            $response = Http::get("{$this->baseUrl}/eod/latest", [
                'access_key' => $this->apiKey,
                'symbols' => implode(',', $symbols),
            ]);

            $data = $response->json();
            $results = [];

            foreach ($data['data'] ?? [] as $item) {
                if (empty($item)) {
                    continue;
                } // skip empty arrays like [[]]
                $symbol = $item['symbol'] ?? null;
                $price = $item['close'] ?? null;

                if ($symbol && $price) {
                    $results[$symbol] = (float) $price;
                }
            }

            return $results;
        } catch (\Exception $e) {
            Log::error('MarketStackProvider: Stock error', ['msg' => $e->getMessage()]);

            return [];
        }
    }

    public function getCommodityPrices(array $symbols): array
    {
        // Komoditas juga ditarik lewat endpoints EOD di plan basic
        return $this->getLatestRates($symbols);
    }

    /**
     * MENDAPATKAN DAFTAR BURSA EFEK (EXCHANGES)
     */
    public function getExchanges(): array
    {
        if (empty($this->apiKey)) {
            return [];
        }

        try {
            $response = Http::get("{$this->baseUrl}/exchanges", [
                'access_key' => $this->apiKey,
            ]);

            return $response->json()['data'] ?? [];
        } catch (\Exception $e) {
            Log::error('MarketStackProvider: Exchanges error', ['msg' => $e->getMessage()]);

            return [];
        }
    }
}
