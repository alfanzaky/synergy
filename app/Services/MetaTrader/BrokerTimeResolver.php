<?php

namespace App\Services\MetaTrader;

use App\Models\Portfolio;
use Carbon\CarbonImmutable;
use Carbon\CarbonTimeZone;

class BrokerTimeResolver
{
    public const MODE_FIXED_OFFSET = 'fixed_offset';

    public const MODE_NEW_YORK_CLOSE = 'new_york_close';

    public function modeFor(?Portfolio $portfolio): string
    {
        $mode = (string) ($portfolio?->broker_timezone_mode ?? self::MODE_FIXED_OFFSET);

        return in_array($mode, $this->supportedModes(), true)
            ? $mode
            : self::MODE_FIXED_OFFSET;
    }

    public function supportedModes(): array
    {
        return [
            self::MODE_FIXED_OFFSET,
            self::MODE_NEW_YORK_CLOSE,
        ];
    }

    public function offsetHoursFor(?Portfolio $portfolio, CarbonImmutable $utcReferenceTime): int
    {
        return match ($this->modeFor($portfolio)) {
            self::MODE_NEW_YORK_CLOSE => $this->newYorkCloseOffset($utcReferenceTime),
            default => $this->fixedOffset($portfolio),
        };
    }

    public function brokerWallTimestampToUtc(?Portfolio $portfolio, int $brokerWallTimestamp): CarbonImmutable
    {
        $reference = CarbonImmutable::createFromTimestampUTC($brokerWallTimestamp);

        return $this->brokerWallDateTimeToUtc($portfolio, $reference);
    }

    public function brokerWallDateTimeToUtc(?Portfolio $portfolio, CarbonImmutable $brokerWallTime): CarbonImmutable
    {
        $reference = $brokerWallTime->setTimezone('UTC');
        $offset = $this->offsetHoursFor($portfolio, $reference);

        return $reference->subHours($offset)->setTimezone('UTC');
    }

    public function utcToBrokerTime(?Portfolio $portfolio, CarbonImmutable $utcTime): CarbonImmutable
    {
        $offset = $this->offsetHoursFor($portfolio, $utcTime->setTimezone('UTC'));

        return $utcTime->setTimezone('UTC')->addHours($offset);
    }

    public function timezoneFor(?Portfolio $portfolio, CarbonImmutable $utcReferenceTime): CarbonTimeZone
    {
        return new CarbonTimeZone(sprintf('%+03d:00', $this->offsetHoursFor($portfolio, $utcReferenceTime)));
    }

    public function labelFor(?Portfolio $portfolio, ?CarbonImmutable $utcReferenceTime = null): string
    {
        $mode = $this->modeFor($portfolio);
        $reference = $utcReferenceTime ?? CarbonImmutable::now('UTC');
        $offset = $this->offsetHoursFor($portfolio, $reference);
        $offsetLabel = $offset === 0 ? 'UTC' : sprintf('UTC%+d', $offset);

        return match ($mode) {
            self::MODE_NEW_YORK_CLOSE => "New York Close ({$offsetLabel} now)",
            default => "Fixed {$offsetLabel}",
        };
    }

    private function fixedOffset(?Portfolio $portfolio): int
    {
        $offset = $portfolio?->broker_timezone_offset;

        if ($offset === null) {
            $offset = $portfolio?->broker_timezone ?? 0;
        }

        return max(-12, min(14, (int) $offset));
    }

    private function newYorkCloseOffset(CarbonImmutable $utcReferenceTime): int
    {
        $newYorkTime = $utcReferenceTime->setTimezone('America/New_York');

        return $newYorkTime->isDST() ? 3 : 2;
    }
}
