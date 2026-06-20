<?php

namespace Tests\Unit;

use App\Models\Portfolio;
use App\Services\MetaTrader\BrokerTimeResolver;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class BrokerTimeResolverTest extends TestCase
{
    public function test_fixed_offset_uses_configured_broker_timezone_offset(): void
    {
        $portfolio = new Portfolio([
            'broker_timezone_mode' => BrokerTimeResolver::MODE_FIXED_OFFSET,
            'broker_timezone_offset' => 7,
        ]);

        $resolver = new BrokerTimeResolver;
        $utcTime = CarbonImmutable::parse('2026-01-15 12:00:00', 'UTC');

        $this->assertSame(7, $resolver->offsetHoursFor($portfolio, $utcTime));
        $this->assertSame('2026-01-15 19:00:00', $resolver->utcToBrokerTime($portfolio, $utcTime)->toDateTimeString());
        $this->assertSame('2026-01-15 05:00:00', $resolver->brokerWallTimestampToUtc($portfolio, $utcTime->timestamp)->toDateTimeString());
    }

    public function test_new_york_close_uses_utc_plus_two_during_new_york_standard_time(): void
    {
        $portfolio = new Portfolio([
            'broker_timezone_mode' => BrokerTimeResolver::MODE_NEW_YORK_CLOSE,
        ]);

        $resolver = new BrokerTimeResolver;
        $utcTime = CarbonImmutable::parse('2026-01-15 12:00:00', 'UTC');

        $this->assertSame(2, $resolver->offsetHoursFor($portfolio, $utcTime));
        $this->assertSame('2026-01-15 14:00:00', $resolver->utcToBrokerTime($portfolio, $utcTime)->toDateTimeString());
    }

    public function test_new_york_close_uses_utc_plus_three_during_new_york_daylight_time(): void
    {
        $portfolio = new Portfolio([
            'broker_timezone_mode' => BrokerTimeResolver::MODE_NEW_YORK_CLOSE,
        ]);

        $resolver = new BrokerTimeResolver;
        $utcTime = CarbonImmutable::parse('2026-06-15 12:00:00', 'UTC');

        $this->assertSame(3, $resolver->offsetHoursFor($portfolio, $utcTime));
        $this->assertSame('2026-06-15 15:00:00', $resolver->utcToBrokerTime($portfolio, $utcTime)->toDateTimeString());
    }

    public function test_unknown_mode_falls_back_to_fixed_offset(): void
    {
        $portfolio = new Portfolio([
            'broker_timezone_mode' => 'whatever_humans_invent_next',
            'broker_timezone_offset' => 4,
        ]);

        $resolver = new BrokerTimeResolver;
        $utcTime = CarbonImmutable::parse('2026-06-15 12:00:00', 'UTC');

        $this->assertSame(BrokerTimeResolver::MODE_FIXED_OFFSET, $resolver->modeFor($portfolio));
        $this->assertSame(4, $resolver->offsetHoursFor($portfolio, $utcTime));
    }
}
