<?php

namespace App\Contracts;

interface ForexProviderInterface
{
    /**
     * Mengambil kurs terbaru untuk daftar simbol tertentu.
     *
     * @param  string  $base  Kurs dasar (default biasanya USD).
     * @param  array  $symbols  Daftar simbol target (misal: EUR, GBP, JPY).
     * @return array Array asosiatif ['SYMBOL' => rate].
     */
    /**
     * Mengambil kurs historis untuk tanggal tertentu.
     *
     * @param  string  $date  Tanggal dalam format YYYY-MM-DD.
     * @param  string  $base  Kurs dasar (default USD).
     * @param  array  $symbols  Daftar simbol target.
     * @return array Array asosiatif ['SYMBOL' => rate].
     */
    public function getHistoricalRates(string $date, string $base, array $symbols): array;
}
