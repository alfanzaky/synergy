<?php

namespace App\Services\MetaTrader;

class Mt5MoneyNormalizer
{
    private const CENT_CURRENCY_MAP = [
        'USC' => 'USD',
        'EUC' => 'EUR',
        'GBC' => 'GBP',
        'CHC' => 'CHF',
        'CAC' => 'CAD',
        'AUC' => 'AUD',
        'NZC' => 'NZD',
        'JPC' => 'JPY',
    ];

    public static function rawCurrencyFromPayload(array $payload, ?string $fallback = null): string
    {
        $currency = data_get($payload, 'account.currency')
            ?? data_get($payload, 'currency')
            ?? $fallback
            ?? 'USD';

        return strtoupper((string) $currency);
    }

    public static function displayCurrency(?string $currency): string
    {
        $currency = strtoupper((string) ($currency ?: 'USD'));

        return self::CENT_CURRENCY_MAP[$currency] ?? $currency;
    }

    public static function scaleForCurrency(?string $currency): float
    {
        $currency = strtoupper((string) ($currency ?: ''));

        return array_key_exists($currency, self::CENT_CURRENCY_MAP) ? 0.01 : 1.0;
    }

    public static function normalize(mixed $value, ?string $currency): float
    {
        return (float) ($value ?? 0) * self::scaleForCurrency($currency);
    }

    public static function isCentCurrency(?string $currency): bool
    {
        return self::scaleForCurrency($currency) !== 1.0;
    }
}
