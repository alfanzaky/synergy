<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Services\MarketPriceService;
use App\Services\WatchlistService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SymbolController extends Controller
{
    protected $watchlistService;

    protected $marketPriceService;

    public function __construct(
        WatchlistService $watchlistService,
        MarketPriceService $marketPriceService
    ) {
        $this->watchlistService = $watchlistService;
        $this->marketPriceService = $marketPriceService;
    }

    /**
     * Memvalidasi simbol dan mengembalikan metadata dari penyedia data
     */
    public function validateSymbol(Request $request)
    {
        $symbolStr = $request->query('symbol');

        if (! $symbolStr || strlen($symbolStr) < 2) {
            return response()->json([
                'valid' => false,
                'message' => 'Simbol terlalu pendek',
            ]);
        }

        try {
            $metadata = $this->watchlistService->getSymbolMetadata($symbolStr);

            return response()->json([
                'valid' => true,
                'data' => $metadata,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'valid' => false,
                'message' => 'Gagal memvalidasi simbol',
            ]);
        }
    }

    /**
     * Mengambil harga live dari berbagai penyedia (Pola Provider)
     */
    public function getLivePrices(Request $request)
    {
        $symbolsStr = $request->query('symbols'); // CSV: BTC,ETH,AAPL,OIL
        $type = $request->query('type', 'crypto');
        $symbols = array_filter(explode(',', $symbolsStr));

        if (empty($symbols)) {
            return response()->json(['success' => false, 'message' => 'No symbols provided']);
        }

        $data = $this->marketPriceService->getCachedPrices($type, $symbols);

        if ($type === 'stock' || $type === 'commodity') {
            $formatted = [];
            foreach ($data as $s => $v) {
                $formatted[] = [
                    'symbol' => $s,
                    'price' => $v['price'],
                    'change' => $v['change'],
                ];
            }

            return response()->json(['success' => true, 'data' => $formatted]);
        }

        return response()->json(['success' => true, 'rates' => $data]);
    }

    /**
     * Mencari simbol dari berbagai penyedia data (Agregasi + Cache)
     */
    protected function getMt5Matches($query, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return [];
        }

        // Ambil portfolio default (aktif) milik user
        $portfolio = $user->portfolios()->where('is_default', true)->first();
        if (! $portfolio) {
            return [];
        }

        $cacheKey = "mt5_payload_{$portfolio->id}";
        $cached = Cache::get($cacheKey);

        if (! $cached || ! isset($cached['payload']['symbols'])) {
            return [];
        }

        $query = strtoupper($query);
        $matches = [];

        foreach ($cached['payload']['symbols'] as $s) {
            $symbol = strtoupper($s['symbol'] ?? '');

            if (empty($query) || str_contains($symbol, $query)) {
                $matches[] = [
                    'symbol' => $symbol,
                    'api_ticker' => $symbol, // MT5 ticker is the symbol itself
                    'name' => $symbol,
                    'type' => 'forex', // Default, bisa dipertajam nanti
                    'source' => 'MT5 Terminal',
                    'source_logo' => '/images/broker-icon.png',
                    'is_mt5' => true,
                    'price' => $s['bid'] ?? $s['price'] ?? null,
                ];
            }

            if (count($matches) > 30) {
                break;
            }
        }

        return $matches;
    }

    public function search(Request $request)
    {
        $query = strtoupper($request->query('query', ''));

        if (empty($query) || strlen($query) < 2) {
            // Pencarian default jika query sangat pendek (opsional, misal koin populer)
            if (strlen($query) < 2) {
                return response()->json([]);
            }
        }

        $cacheKey = 'search_v6:'.md5($query);

        $result = Cache::remember($cacheKey, 3600, function () use ($query, $request) {
            try {
                // 0. Local Fast Match (Wajib Ada)
                $localResults = $this->getLocalMatches($query);

                // 1. MT5 Terminal Match (Hanya jika user login dan punya portfolio)
                $mt5Results = $this->getMt5Matches($query, $request);

                // 2. Search Yahoo Finance (Stocks, Forex, Metal)
                $yahooResults = $this->searchYahoo($query);

                // 3. Search OKX (Crypto)
                $okxResults = $this->searchOkx($query);

                // Combine and prioritize: MT5 > Local > OKX > Yahoo
                $results = array_merge($mt5Results, $localResults, $okxResults, $yahooResults);

                // Hapus duplikat berdasarkan symbol
                $results = collect($results)->unique('symbol')->values()->all();

                return collect($results)->sortByDesc(function ($item) use ($query) {
                    // Ranking: MT5 source gets boost
                    $score = 0;
                    $s = strtoupper($item['symbol']);

                    if ($s === $query) {
                        $score += 100;
                    }
                    if (str_starts_with($s, $query)) {
                        $score += 50;
                    }
                    if (isset($item['is_mt5']) && $item['is_mt5']) {
                        $score += 30;
                    } // Boost MT5

                    return $score;
                })->take(50)->values();

            } catch (\Exception $e) {
                Log::error('Search error: '.$e->getMessage());

                return [];
            }
        });

        return response()->json($result);
    }

    protected function getLocalMatches($query)
    {
        $matches = [];
        $query = strtoupper($query);

        $popular = [
            'XAU' => [
                'symbol' => 'GOLD', 'api_ticker' => 'GC=F', 'name' => 'Gold Spot', 'type' => 'metal',
                'source' => 'yahoo', 'source_logo' => 'https://s.yimg.com/os/mit/media/p/common/images/favicon_new-7483e51.ico',
            ],
            'GOLD' => [
                'symbol' => 'GOLD', 'api_ticker' => 'GC=F', 'name' => 'Gold Spot', 'type' => 'metal',
                'source' => 'yahoo', 'source_logo' => 'https://s.yimg.com/os/mit/media/p/common/images/favicon_new-7483e51.ico',
            ],
            'XAG' => [
                'symbol' => 'SILVER', 'api_ticker' => 'SI=F', 'name' => 'Silver Spot', 'type' => 'metal',
                'source' => 'yahoo', 'source_logo' => 'https://s.yimg.com/os/mit/media/p/common/images/favicon_new-7483e51.ico',
            ],
            'SILVER' => [
                'symbol' => 'SILVER', 'api_ticker' => 'SI=F', 'name' => 'Silver Spot', 'type' => 'metal',
                'source' => 'yahoo', 'source_logo' => 'https://s.yimg.com/os/mit/media/p/common/images/favicon_new-7483e51.ico',
            ],
        ];

        foreach ($popular as $key => $data) {
            if (str_contains($key, $query)) {
                $matches[] = $data;
            }
        }

        return $matches;
    }

    protected function searchYahoo($query)
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            ])->get('https://query2.finance.yahoo.com/v1/finance/search', [
                'q' => $query,
                'quotesCount' => 20,
                'newsCount' => 0,
            ]);

            if (! $response->successful()) {
                Log::warning('Yahoo Finance search failed', ['status' => $response->status(), 'body' => $response->body()]);

                return [];
            }

            $quotes = $response->json()['quotes'] ?? [];
            $results = [];

            foreach ($quotes as $quote) {
                $quoteType = $quote['quoteType'] ?? '';
                $apiTicker = $quote['symbol'];
                $symbol = $apiTicker;
                $type = 'stock'; // default

                if ($quoteType === 'CURRENCY') {
                    $type = 'forex';
                    // Bersihkan '=X' dan normalkan forex (e.g. CHF=X -> USDCHF atau sejenis)
                    $symbol = str_replace('=X', '', $apiTicker);
                    if (strlen($symbol) === 3) {
                        // Jika hanya 3 huruf (e.g. IDR=X), jadikan USDIDR agar chart TradingView jalan
                        $symbol = 'USD'.$symbol;
                    }
                } elseif ($quoteType === 'EQUITY' || $quoteType === 'ETF') {
                    $type = 'stock';
                } elseif ($quoteType === 'INDEX') {
                    $type = 'index';
                    $symbol = str_replace('^', '', $apiTicker); // TradingView biasanya tanpa ^
                } elseif ($quoteType === 'FUTURE' || $quoteType === 'COMMODITY') {
                    if (in_array($apiTicker, ['GC=F', 'SI=F', 'HG=F', 'PA=F', 'PL=F'])) {
                        $type = 'metal';
                        $symbol = match ($apiTicker) {
                            'GC=F' => 'GOLD',
                            'SI=F' => 'SILVER',
                            default => str_replace('=F', '', $apiTicker)
                        };
                    } else {
                        $type = 'commodity';
                        $symbol = str_replace('=F', '', $apiTicker);
                    }
                }

                $results[] = [
                    'symbol' => $symbol,
                    'api_ticker' => $apiTicker,
                    'name' => $quote['shortname'] ?? $quote['longname'] ?? $symbol,
                    'type' => $type,
                    'source' => 'yahoo',
                    'source_logo' => 'https://s.yimg.com/os/mit/media/p/common/images/favicon_new-7483e51.ico',
                ];
            }

            return $results;
        } catch (\Exception $e) {
            return [];
        }
    }

    protected function searchOkx($query)
    {
        try {
            $allOkx = Cache::remember('okx_instruments_list_v2', 86400, function () {
                $res = Http::get('https://www.okx.com/api/v5/public/instruments', ['instType' => 'SPOT']);

                return $res->successful() ? ($res->json()['data'] ?? []) : [];
            });

            $matches = [];
            foreach ($allOkx as $inst) {
                $instId = $inst['instId'];
                $baseCcy = $inst['baseCcy'];
                $quoteCcy = $inst['quoteCcy'];

                // Cari di ID Instrumen, Base Currency, atau Quote Currency (Penting untuk pencarian 'USD' / 'IDR')
                if (str_contains($instId, $query) || str_contains($baseCcy, $query) || str_contains($quoteCcy, $query)) {
                    $apiTicker = $instId;
                    $symbol = str_replace('-', '', $instId);

                    // Normalkan USDT -> USD untuk Chart TradingView
                    if (str_ends_with($symbol, 'USDT')) {
                        $symbol = str_replace('USDT', 'USD', $symbol);
                    }

                    $matches[] = [
                        'symbol' => $symbol,
                        'api_ticker' => $apiTicker,
                        'name' => "{$baseCcy} / {$quoteCcy}",
                        'type' => 'crypto',
                        'source' => 'okx',
                        'source_logo' => 'https://www.okx.com/favicon.ico',
                    ];

                    if (count($matches) > 30) {
                        break;
                    }
                }
            }

            return $matches;
        } catch (\Exception $e) {
            return [];
        }
    }
}
