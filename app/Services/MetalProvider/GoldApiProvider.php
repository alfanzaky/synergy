<?php

namespace App\Services\MetalProvider;

use App\Contracts\MetalProviderInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoldApiProvider implements MetalProviderInterface
{
    protected ?string $apiKey;

    protected string $baseUrl = 'https://www.goldapi.io/api';

    /**
     * Mapping simbol internal → simbol GoldAPI.
     */
    protected array $symbolMap = [
        'XAUUSD' => 'XAU',
        'XAGUSD' => 'XAG',
    ];

    public function __construct()
    {
        $this->apiKey = env('GOLDAPI_KEY');
    }

    /**
     * {@inheritDoc}
     */
    public function getLatestPrices(array $symbols): array
    {
        if (empty($this->apiKey)) {
            Log::error('GoldApiProvider: API Key is missing.');

            return [];
        }

        $results = [];

        foreach ($symbols as $symbol) {
            $upper = strtoupper($symbol);
            $metalCode = $this->symbolMap[$upper] ?? null;

            if (! $metalCode) {
                continue;
            }

            // Cache per metal selama 5 menit untuk menghemat API quota
            $cacheKey = "goldapi_{$metalCode}_usd";
            $cached = Cache::get($cacheKey);

            if ($cached !== null) {
                $results[$upper] = (float) $cached;

                continue;
            }

            try {
                $response = Http::withHeaders([
                    'x-access-token' => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])->get("{$this->baseUrl}/{$metalCode}/USD");

                if ($response->successful()) {
                    $data = $response->json();
                    $price = $data['price'] ?? $data['price_gram_24k'] ?? null;

                    if ($price && $price > 0) {
                        $results[$upper] = (float) $price;
                        Cache::put($cacheKey, $price, 300); // 5 menit
                    }
                } else {
                    Log::warning("GoldApiProvider: Failed for {$metalCode}", [
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Exception $e) {
                Log::error("GoldApiProvider: Exception for {$metalCode}", [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $results;
    }
}
