<?php

namespace App\Services\CryptoProvider;

use App\Contracts\CryptoProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CoinGeckoProvider implements CryptoProviderInterface
{
    protected string $baseUrl = 'https://api.coingecko.com/api/v3';

    /**
     * Map internal symbols (BTC) to CoinGecko IDs.
     */
    protected array $idMap = [
        'BTC' => 'bitcoin',
        'ETH' => 'ethereum',
        'XRP' => 'ripple',
        'SOL' => 'solana',
        'BNB' => 'binancecoin',
        'ADA' => 'cardano',
        'DOGE' => 'dogecoin',
        'LTC' => 'litecoin',
        'DOT' => 'polkadot',
        'MATIC' => 'matic-network',
        'TRX' => 'tron',
        'AVAX' => 'avalanche-2',
        'LINK' => 'chainlink',
        'XMR' => 'monero',
        'ATOM' => 'cosmos',
        'ETC' => 'ethereum-classic',
        'BCH' => 'bitcoin-cash',
        'NEAR' => 'near',
        'ICP' => 'internet-computer',
        'FIL' => 'filecoin',
    ];

    /**
     * {@inheritDoc}
     */
    public function getLatestRates(array $symbols): array
    {
        try {
            $cgIds = [];
            $tickerToId = [];

            foreach ($symbols as $symbol) {
                $base = str_replace('USD', '', strtoupper($symbol));
                if (isset($this->idMap[$base])) {
                    $id = $this->idMap[$base];
                    $cgIds[] = $id;
                    $tickerToId[$symbol] = $id;
                }
            }

            if (empty($cgIds)) {
                return [];
            }

            $response = Http::get("{$this->baseUrl}/simple/price", [
                'ids' => implode(',', array_unique($cgIds)),
                'vs_currencies' => 'usd',
            ]);

            if (! $response->successful()) {
                return [];
            }

            $data = $response->json();
            $results = [];

            foreach ($tickerToId as $symbol => $id) {
                if (isset($data[$id]['usd'])) {
                    $results[$symbol] = (float) $data[$id]['usd'];
                }
            }

            return $results;
        } catch (\Exception $e) {
            Log::error('CoinGeckoProvider: Exception', ['message' => $e->getMessage()]);

            return [];
        }
    }
}
