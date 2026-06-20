<?php

namespace App\Services\ForexProvider;

use App\Contracts\ForexProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExchangerateHostProvider implements ForexProviderInterface
{
    protected ?string $apiKey;

    protected string $baseUrl = 'http://api.exchangerate.host';

    public function __construct()
    {
        $this->apiKey = config('services.exchangerate_host.key') ?? env('EXCHANGE_API_KEY');
    }

    /**
     * {@inheritDoc}
     */
    public function getLatestRates(string $base, array $symbols): array
    {
        if (empty($this->apiKey)) {
            Log::error('ExchangerateHostProvider: API Key is missing.');

            return [];
        }

        // VERIFIKASI KUOTA: Tambahkan log setiap kali API dipanggil secara fisik
        Log::info('ExchangerateHostProvider: EXECUTING SINGLE API CALL TO PROVIDER', [
            'base' => $base,
            'symbols_count' => count($symbols),
        ]);

        try {
            // Karena API free-tier memakai 'source=USD', ia mereturn nilai untuk USDXXX (seperti USDEUR, USDJPY).
            $response = Http::get("{$this->baseUrl}/live", [
                'access_key' => $this->apiKey,
                // Mengambil nilai semua currencies default terhadap USD
                'source' => 'USD',
                'format' => 1,
            ]);

            if ($response->failed()) {
                Log::error('ExchangerateHostProvider: API request failed');

                return [];
            }

            $data = $response->json();

            if (! ($data['success'] ?? false)) {
                return [];
            }

            // Quotes default berformat: "USDJPY" => 150.12, "USDEUR" => 0.92, dst.
            $quotes = $data['quotes'] ?? [];
            $results = [];

            foreach ($symbols as $pair) {
                $pair = strtoupper($pair);

                // Jika mencari USDJPY, langsung cocok
                if (isset($quotes[$pair])) {
                    $results[$pair] = (float) $quotes[$pair];
                }
                // Jika mencari EURUSD, kita ambil 'USDEUR' dan membalik (1 / USDEUR)
                else {
                    $inversePair = 'USD'.substr($pair, 0, 3);
                    if (isset($quotes[$inversePair]) && $quotes[$inversePair] > 0) {
                        $results[$pair] = 1 / (float) $quotes[$inversePair];
                    }
                }
            }

            return $results;

        } catch (\Exception $e) {
            Log::error('ExchangerateHostProvider: Exception occurred', [
                'message' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * {@inheritDoc}
     */
    public function getHistoricalRates(string $date, string $base, array $symbols): array
    {
        if (empty($this->apiKey)) {
            Log::error('ExchangerateHostProvider: API Key is missing for historical data.');

            return [];
        }

        try {
            $symbolsStr = implode(',', $symbols);

            $response = Http::get("{$this->baseUrl}/historical", [
                'access_key' => $this->apiKey,
                'date' => $date,
                'source' => $base,
                'currencies' => $symbolsStr,
            ]);

            if ($response->failed()) {
                Log::error('ExchangerateHostProvider: Historical API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [];
            }

            $data = $response->json();

            if (! ($data['success'] ?? false)) {
                Log::error('ExchangerateHostProvider: Historical API returned success=false', [
                    'error' => $data['error'] ?? 'Unknown error',
                ]);

                return [];
            }

            $results = [];
            foreach ($data['quotes'] ?? [] as $pair => $rate) {
                $results[$pair] = $rate;
            }

            return $results;

        } catch (\Exception $e) {
            Log::error('ExchangerateHostProvider: Historical Exception occurred', [
                'message' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
