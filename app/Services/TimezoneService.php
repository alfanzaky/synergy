<?php

namespace App\Services;

use App\Models\Portfolio;
use App\Services\MetaTrader\BrokerTimeResolver;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

class TimezoneService
{
    public function __construct(
        private readonly BrokerTimeResolver $brokerTimeResolver,
    ) {}

    /**
     * Normalize an MT5 broker/server timestamp into UTC for database storage.
     *
     * Legacy fixed-offset path. Prefer brokerTimestampToUtc() when a Portfolio
     * is available so DST-aware broker profiles can be applied.
     */
    public function getWibTimeFromBrokerTime(int $mt5Timestamp, int $brokerOffsetHours): Carbon
    {
        return Carbon::createFromTimestampUTC($mt5Timestamp)->subHours($brokerOffsetHours);
    }

    /**
     * Normalize an MT5 broker/server wall-clock timestamp using the portfolio
     * broker time profile. This supports fixed offsets and New York close DST.
     */
    public function brokerTimestampToUtc(Portfolio $portfolio, int $mt5Timestamp): Carbon
    {
        return Carbon::instance(
            $this->brokerTimeResolver->brokerWallTimestampToUtc($portfolio, $mt5Timestamp)->toDateTime()
        )->setTimezone('UTC');
    }

    public function manualBrokerDateTimeToUtc(Portfolio $portfolio, string|Carbon $dateTime): Carbon
    {
        $brokerWallTime = $dateTime instanceof Carbon
            ? CarbonImmutable::create(
                $dateTime->year,
                $dateTime->month,
                $dateTime->day,
                $dateTime->hour,
                $dateTime->minute,
                $dateTime->second,
                'UTC'
            )
            : CarbonImmutable::parse($dateTime, 'UTC');

        return Carbon::instance(
            $this->brokerTimeResolver->brokerWallDateTimeToUtc($portfolio, $brokerWallTime)->toDateTime()
        )->setTimezone('UTC');
    }

    /**
     * Convert any Carbon instance to UTC for database storage.
     */
    public function convertToWibForDb(Carbon $dateTime): Carbon
    {
        return $dateTime->copy()->setTimezone('UTC');
    }

    /**
     * Get current time in UTC for database storage.
     */
    public function nowWibForDb(): Carbon
    {
        return Carbon::now('UTC');
    }
}
