<?php

namespace App\Services\CryptoProvider;

use App\Contracts\CryptoProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OkxProvider implements CryptoProviderInterface
{
    protected string $baseUrl = 'https://www.okx.com/api/v5/market/tickers';

    /**
     * {@inheritDoc}
     */
    public function getLatestRates(array $symbols): array
    {
        try {
            $response = Http::get($this->baseUrl, ['instType' => 'SPOT']);

            if (! $response->successful()) {
                Log::error('OkxProvider: API request failed', ['status' => $response->status()]);

                return [];
            }

            $data = $response->json()['data'] ?? [];
            $allRates = [];

            foreach ($data as $ticker) {
                $instId = $ticker['instId'];
                $price = (float) ($ticker['last'] ?? 0);
                $open24h = (float) ($ticker['open24h'] ?? 0);

                if ($price > 0) {
                    $change = ($open24h > 0) ? (($price - $open24h) / $open24h) * 100 : 0;
                    $allRates[$instId] = [
                        'price' => $price,
                        'change' => $change,
                    ];
                }
            }

            $results = [];
            foreach ($symbols as $symbol) {
                $upper = strtoupper($symbol);
                $format1 = str_replace('USD', '-USDT', $upper);
                $format2 = str_replace('USD', '-USD', $upper);

                if (isset($allRates[$format1])) {
                    $results[$upper] = $allRates[$format1];
                } elseif (isset($allRates[$format2])) {
                    $results[$upper] = $allRates[$format2];
                } elseif (isset($allRates[$upper])) {
                    $results[$upper] = $allRates[$upper];
                }
            }

            return $results;
        } catch (\Exception $e) {
            Log::error('OkxProvider: Exception', ['message' => $e->getMessage()]);

            return [];
        }
    }
}
