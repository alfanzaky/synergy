<?php

namespace App\Services\CryptoProvider;

use App\Contracts\CryptoProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CoinLayerProvider implements CryptoProviderInterface
{
    protected ?string $apiKey;

    protected string $baseUrl = 'https://api.coinlayer.com';

    public function __construct()
    {
        $this->apiKey = env('COINLAYER_API_KEY');
    }

    public function getLatestRates(array $symbols): array
    {
        if (empty($this->apiKey)) {
            Log::error('CoinLayerProvider: API Key is missing.');

            return [];
        }

        try {
            $clSymbols = array_map(fn ($s) => str_replace('USD', '', strtoupper($s)), $symbols);

            $response = Http::get("{$this->baseUrl}/live", [
                'access_key' => $this->apiKey,
                'symbols' => implode(',', $clSymbols),
                'target' => 'USD',
            ]);

            $data = $response->json();

            if (! ($data['success'] ?? false)) {
                Log::error('CoinLayerProvider: API failed', ['error' => $data['error'] ?? 'Unknown']);

                return [];
            }

            $rates = [];
            foreach ($data['rates'] ?? [] as $ticker => $price) {
                $rates[$ticker.'USD'] = $price;
            }

            return $rates;

        } catch (\Exception $e) {
            Log::error('CoinLayerProvider: Exception', ['message' => $e->getMessage()]);

            return [];
        }
    }
}
