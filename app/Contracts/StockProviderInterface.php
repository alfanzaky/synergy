<?php

namespace App\Contracts;

interface StockProviderInterface
{
    /**
     * Mengambil harga saham terbaru (EOD).
     */
    public function getLatestRates(array $symbols): array;

    /**
     * Mengambil harga komoditas terbaru.
     */
    public function getCommodityPrices(array $symbols): array;
}
