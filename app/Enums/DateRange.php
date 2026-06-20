<?php

namespace App\Enums;

use Carbon\Carbon;

enum DateRange: string
{
    case ONE_DAY = '1d';
    case SEVEN_DAYS = '7d';
    case THIRTY_DAYS = '30d';
    case NINETY_DAYS = '90d';
    case ONE_YEAR = '1y';

    /**
     * Get all valid values for validation.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get Carbon date instance for the range start.
     */
    public function startDate(): Carbon
    {
        return match ($this) {
            self::ONE_DAY => now()->subDay()->startOfDay(),
            self::SEVEN_DAYS => now()->subDays(7)->startOfDay(),
            self::THIRTY_DAYS => now()->subDays(30)->startOfDay(),
            self::NINETY_DAYS => now()->subDays(90)->startOfDay(),
            self::ONE_YEAR => now()->subYear()->startOfDay(),
        };
    }
}
