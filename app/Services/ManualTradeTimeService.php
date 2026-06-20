<?php

namespace App\Services;

use App\Models\Portfolio;

class ManualTradeTimeService
{
    public function __construct(private readonly TimezoneService $timezone) {}

    public function normalize(Portfolio $portfolio, mixed $value): string
    {
        if ($value === null || $value === '') {
            return $this->timezone->nowWibForDb()->toIso8601ZuluString();
        }

        return $this->timezone->manualBrokerDateTimeToUtc($portfolio, (string) $value)->toIso8601ZuluString();
    }
}
