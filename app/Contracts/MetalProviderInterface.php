<?php

namespace App\Contracts;

interface MetalProviderInterface
{
    /**
     * Mengambil harga logam spot terbaru.
     */
    public function getLatestPrices(array $symbols): array;
}
