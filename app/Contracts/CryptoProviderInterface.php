<?php

namespace App\Contracts;

interface CryptoProviderInterface
{
    /**
     * Mengambil kurs crypto terbaru.
     *
     * @param  array  $symbols  Daftar ticker (misal: BTC, ETH).
     * @return array Array asosiatif ['BTCUSD' => price].
     */
    public function getLatestRates(array $symbols): array;
}
