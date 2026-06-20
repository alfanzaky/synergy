<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * SymbolResolver
 *
 * Bertanggung jawab untuk menentukan metadata simbol (type, source, name, api_ticker)
 * berdasarkan penamaan atau database master.
 *
 * Memindahkan logika ini dari WatchlistService ke sini mempermudah transisi
 * dari logic-driven (regex) ke data-driven (database/API metadata).
 */
class SymbolResolver
{
    /**
     * Suffix broker yang umum dan perlu dibersihkan untuk mapping API.
     */
    protected const BROKER_SUFFIXES = ['.m', '.pro', '.raw', '_i', '.ecn'];

    /**
     * Resolve metadata lengkap untuk sebuah simbol string.
     */
    public function resolve(string $symbol): array
    {
        $cleanSymbol = $this->getCleanTicker($symbol);

        // 1. Cek Metal
        if ($this->isMetal($cleanSymbol)) {
            return $this->resolveMetal($cleanSymbol, $symbol);
        }

        // 2. Cek Commodity
        if ($this->isCommodity($cleanSymbol)) {
            return $this->resolveCommodity($cleanSymbol, $symbol);
        }

        // 3. Cek Crypto
        if ($this->isCrypto($cleanSymbol)) {
            return $this->resolveCrypto($cleanSymbol, $symbol);
        }

        // 4. Cek Forex
        if ($this->isForex($cleanSymbol)) {
            return $this->resolveForex($cleanSymbol, $symbol);
        }

        // 5. Fallback ke Stock/Index
        return $this->resolveStock($cleanSymbol, $symbol);
    }

    /**
     * Bersihkan ticker dari suffix broker agar bisa di-map ke provider harga (Yahoo/OKX).
     */
    public function getCleanTicker(string $symbol): string
    {
        $s = strtoupper($symbol);
        foreach (self::BROKER_SUFFIXES as $suffix) {
            if (str_ends_with($s, strtoupper($suffix))) {
                return Str::replaceLast(strtoupper($suffix), '', $s);
            }
        }

        return $s;
    }

    protected function isMetal(string $s): bool
    {
        return in_array($s, ['XAUUSD', 'XAGUSD', 'XAU', 'XAG', 'XAU=F', 'GC=F', 'SI=F', 'XAG=F']);
    }

    protected function isCommodity(string $s): bool
    {
        return in_array($s, ['OIL', 'GAS', 'COPPER', 'CL=F', 'NG=F', 'UKOIL', 'USOIL', 'WTI', 'BRENT']);
    }

    protected function isCrypto(string $s): bool
    {
        // Crypto biasanya berakhiran USD/USDT tapi bukan Forex Major/Minor
        if (! str_ends_with($s, 'USD') && ! str_ends_with($s, 'USDT')) {
            return false;
        }

        $forexMajors = ['EUR', 'GBP', 'AUD', 'NZD', 'USD', 'CAD', 'CHF', 'JPY'];

        return ! in_array(substr($s, 0, 3), $forexMajors);
    }

    protected function isForex(string $s): bool
    {
        return strlen($s) === 6 || str_contains($s, '=X');
    }

    protected function resolveMetal(string $clean, string $original): array
    {
        $isGold = str_contains($clean, 'XAU') || str_contains($clean, 'GC');

        return [
            'type' => 'metal',
            'source' => 'yahoo',
            'source_logo' => 'https://s.yimg.com/os/mit/media/p/common/images/favicon_new-7483e51.ico',
            'name' => $isGold ? 'Gold Spot' : 'Silver Spot',
            'api_ticker' => $clean,
        ];
    }

    protected function resolveCommodity(string $clean, string $original): array
    {
        $name = match (true) {
            str_contains($clean, 'OIL') || str_contains($clean, 'CL') || str_contains($clean, 'WTI') || str_contains($clean, 'BRENT') => 'Crude Oil',
            str_contains($clean, 'GAS') || str_contains($clean, 'NG') => 'Natural Gas',
            default => 'Commodity'
        };

        return [
            'type' => 'commodity',
            'source' => 'yahoo',
            'source_logo' => 'https://s.yimg.com/os/mit/media/p/common/images/favicon_new-7483e51.ico',
            'name' => $name,
            'api_ticker' => $clean,
        ];
    }

    protected function resolveCrypto(string $clean, string $original): array
    {
        return [
            'type' => 'crypto',
            'source' => 'okx',
            'source_logo' => 'https://www.okx.com/favicon.ico',
            'name' => Str::replace(['USD', 'USDT'], '', $clean),
            'api_ticker' => $clean,
        ];
    }

    protected function resolveForex(string $clean, string $original): array
    {
        $name = str_contains($clean, '=X')
            ? str_replace('=X', '', $clean)
            : substr($clean, 0, 3).'/'.substr($clean, 3, 3);

        return [
            'type' => 'forex',
            'source' => 'yahoo',
            'source_logo' => 'https://s.yimg.com/os/mit/media/p/common/images/favicon_new-7483e51.ico',
            'name' => $name,
            'api_ticker' => $clean,
        ];
    }

    protected function resolveStock(string $clean, string $original): array
    {
        return [
            'type' => 'stock',
            'source' => 'yahoo',
            'source_logo' => 'https://s.yimg.com/os/mit/media/p/common/images/favicon_new-7483e51.ico',
            'name' => $clean,
            'api_ticker' => $clean,
        ];
    }
}
