<?php

namespace App\Services\MetaTrader;

use App\Models\BrokerTimeObservation;
use App\Models\Portfolio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class BrokerTimeObservationService
{
    public function recordFromPayload(Portfolio $portfolio, array $payload, string $eventType): ?BrokerTimeObservation
    {
        if (! Schema::hasTable('broker_time_observations')) {
            return null;
        }

        $offsetMinutes = $this->resolveOffsetMinutes($payload);

        if ($offsetMinutes === null || ! $this->isSaneOffset($offsetMinutes)) {
            return null;
        }

        return BrokerTimeObservation::create([
            'portfolio_id' => $portfolio->id,
            'observed_at_utc' => now('UTC'),
            'source' => 'mt5_ea',
            'event_type' => $eventType,
            'broker_server' => $this->brokerServer($payload),
            'server_time_raw' => $this->rawValue($payload, [
                'broker_time.server_time',
                'broker_time.server_timestamp',
                'server_time',
                'server_timestamp',
                'timestamp',
            ]),
            'gmt_time_raw' => $this->rawValue($payload, [
                'broker_time.gmt_time',
                'broker_time.gmt_timestamp',
                'gmt_time',
                'gmt_timestamp',
            ]),
            'server_offset_minutes' => $offsetMinutes,
            'broker_timestamp_ms' => isset($payload['broker_timestamp_ms'])
                ? (int) $payload['broker_timestamp_ms']
                : null,
            'raw_payload' => [
                'broker_time' => $payload['broker_time'] ?? null,
                'server_offset_minutes' => $this->rawValue($payload, [
                    'broker_time.server_offset_minutes',
                    'broker_time.broker_offset_minutes',
                    'broker_time.server_gmt_offset_minutes',
                    'server_offset_minutes',
                    'broker_offset_minutes',
                    'server_gmt_offset_minutes',
                    'broker_gmt_offset_minutes',
                ]),
                'server_offset_seconds' => $this->rawValue($payload, [
                    'broker_time.server_offset_seconds',
                    'broker_time.broker_offset_seconds',
                    'broker_time.server_gmt_offset_seconds',
                    'server_offset_seconds',
                    'broker_offset_seconds',
                    'server_gmt_offset_seconds',
                    'broker_gmt_offset_seconds',
                ]),
                'server_offset_hours' => $this->rawValue($payload, [
                    'broker_time.server_offset_hours',
                    'broker_time.broker_offset_hours',
                    'broker_time.server_gmt_offset_hours',
                    'server_offset_hours',
                    'broker_offset_hours',
                    'server_gmt_offset_hours',
                    'broker_gmt_offset_hours',
                ]),
            ],
        ]);
    }

    public function latestForPortfolio(Portfolio $portfolio): ?BrokerTimeObservation
    {
        if (! Schema::hasTable('broker_time_observations')) {
            return null;
        }

        return BrokerTimeObservation::query()
            ->where('portfolio_id', $portfolio->id)
            ->latest('observed_at_utc')
            ->latest('id')
            ->first();
    }

    public function latestSummaryForPortfolio(Portfolio $portfolio): array
    {
        $observation = $this->latestForPortfolio($portfolio);

        if (! $observation) {
            return [
                'available' => false,
                'status' => 'unknown',
                'message' => 'No broker server time observation has been received from MT5 yet.',
                'suggested_actions' => [],
                'recent_observations' => [],
            ];
        }

        $summary = $this->observationSummary($portfolio, $observation, includeSuggestions: true);
        $summary['recent_observations'] = $this->recentSummariesForPortfolio($portfolio);

        return $summary;
    }

    public function resolveOffsetMinutes(array $payload): ?int
    {
        $minutes = $this->numericValue($payload, [
            'broker_time.server_offset_minutes',
            'broker_time.broker_offset_minutes',
            'broker_time.server_gmt_offset_minutes',
            'server_offset_minutes',
            'broker_offset_minutes',
            'server_gmt_offset_minutes',
            'broker_gmt_offset_minutes',
        ]);

        if ($minutes !== null) {
            return (int) round($minutes);
        }

        $seconds = $this->numericValue($payload, [
            'broker_time.server_offset_seconds',
            'broker_time.broker_offset_seconds',
            'broker_time.server_gmt_offset_seconds',
            'server_offset_seconds',
            'broker_offset_seconds',
            'server_gmt_offset_seconds',
            'broker_gmt_offset_seconds',
        ]);

        if ($seconds !== null) {
            return (int) round($seconds / 60);
        }

        $hours = $this->numericValue($payload, [
            'broker_time.server_offset_hours',
            'broker_time.broker_offset_hours',
            'broker_time.server_gmt_offset_hours',
            'server_offset_hours',
            'broker_offset_hours',
            'server_gmt_offset_hours',
            'broker_gmt_offset_hours',
        ]);

        if ($hours !== null) {
            return (int) round($hours * 60);
        }

        $serverTime = $this->timestampValue($payload, [
            'broker_time.server_time',
            'broker_time.server_timestamp',
            'server_time',
            'server_timestamp',
        ]);
        $gmtTime = $this->timestampValue($payload, [
            'broker_time.gmt_time',
            'broker_time.gmt_timestamp',
            'gmt_time',
            'gmt_timestamp',
        ]);

        if ($serverTime !== null && $gmtTime !== null) {
            return (int) round(($serverTime - $gmtTime) / 60);
        }

        return null;
    }

    private function recentSummariesForPortfolio(Portfolio $portfolio, int $limit = 5): array
    {
        if (! Schema::hasTable('broker_time_observations')) {
            return [];
        }

        $limit = max(1, min($limit, 20));

        return BrokerTimeObservation::query()
            ->where('portfolio_id', $portfolio->id)
            ->latest('observed_at_utc')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (BrokerTimeObservation $observation): array => $this->observationSummary(
                $portfolio,
                $observation,
                includeSuggestions: false,
            ))
            ->values()
            ->all();
    }

    private function observationSummary(Portfolio $portfolio, BrokerTimeObservation $observation, bool $includeSuggestions): array
    {
        $observedAt = $observation->observed_at_utc
            ? CarbonImmutable::instance($observation->observed_at_utc)->setTimezone('UTC')
            : CarbonImmutable::now('UTC');
        $expectedOffsetMinutes = $this->expectedOffsetMinutes($portfolio, $observedAt);
        $observedOffsetMinutes = (int) $observation->server_offset_minutes;
        $matches = $expectedOffsetMinutes === $observedOffsetMinutes;

        $summary = [
            'available' => true,
            'status' => $matches ? 'matched' : 'mismatched',
            'message' => $matches
                ? 'Observed MT5 broker server offset matches the selected broker time profile.'
                : 'Observed MT5 broker server offset does not match the selected broker time profile.',
            'observed_at_utc' => $observation->observed_at_utc?->toISOString(),
            'source' => $observation->source,
            'event_type' => $observation->event_type,
            'broker_server' => $observation->broker_server,
            'server_time_raw' => $observation->server_time_raw,
            'gmt_time_raw' => $observation->gmt_time_raw,
            'observed_offset_minutes' => $observedOffsetMinutes,
            'observed_offset_label' => $this->offsetLabel($observedOffsetMinutes),
            'expected_offset_minutes' => $expectedOffsetMinutes,
            'expected_offset_label' => $this->offsetLabel($expectedOffsetMinutes),
            'portfolio_timezone_mode' => $portfolio->broker_timezone_mode ?? BrokerTimeResolver::MODE_FIXED_OFFSET,
            'portfolio_timezone_label' => app(BrokerTimeResolver::class)->labelFor($portfolio, $observedAt),
        ];

        if ($includeSuggestions) {
            $summary['suggested_actions'] = $matches
                ? []
                : $this->suggestedActions($portfolio, $observedOffsetMinutes);
        }

        return $summary;
    }

    private function expectedOffsetMinutes(Portfolio $portfolio, CarbonImmutable $observedAt): int
    {
        return app(BrokerTimeResolver::class)->offsetHoursFor($portfolio, $observedAt) * 60;
    }

    private function suggestedActions(Portfolio $portfolio, int $observedOffsetMinutes): array
    {
        if ($observedOffsetMinutes % 60 !== 0) {
            return [];
        }

        $observedOffsetHours = intdiv($observedOffsetMinutes, 60);
        $currentMode = app(BrokerTimeResolver::class)->modeFor($portfolio);
        $actions = [];

        if (in_array($observedOffsetHours, [2, 3], true) && $currentMode !== BrokerTimeResolver::MODE_NEW_YORK_CLOSE) {
            $actions[] = [
                'type' => 'switch_new_york_close',
                'label' => 'Switch to New York Close',
                'description' => 'Use DST-aware UTC+2 / UTC+3 handling for brokers that follow the 5 PM New York close.',
                'broker_timezone_mode' => BrokerTimeResolver::MODE_NEW_YORK_CLOSE,
                'broker_timezone_offset' => 2,
                'broker_timezone' => 2,
            ];
        }

        $actions[] = [
            'type' => 'set_fixed_offset',
            'label' => sprintf('Set Fixed %s', $this->offsetLabel($observedOffsetMinutes)),
            'description' => 'Use this only when your broker server time stays on the observed UTC offset all year.',
            'broker_timezone_mode' => BrokerTimeResolver::MODE_FIXED_OFFSET,
            'broker_timezone_offset' => $observedOffsetHours,
            'broker_timezone' => $observedOffsetHours,
        ];

        return $actions;
    }

    private function offsetLabel(int $offsetMinutes): string
    {
        $sign = $offsetMinutes < 0 ? '-' : '+';
        $absolute = abs($offsetMinutes);
        $hours = intdiv($absolute, 60);
        $minutes = $absolute % 60;

        if ($offsetMinutes === 0) {
            return 'UTC+0';
        }

        if ($minutes === 0) {
            return sprintf('UTC%s%d', $sign, $hours);
        }

        return sprintf('UTC%s%d:%02d', $sign, $hours, $minutes);
    }

    private function numericValue(array $payload, array $keys): ?float
    {
        foreach ($keys as $key) {
            $value = data_get($payload, $key);

            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }

    private function timestampValue(array $payload, array $keys): ?int
    {
        foreach ($keys as $key) {
            $value = data_get($payload, $key);

            if (is_numeric($value)) {
                return (int) $value;
            }

            if (is_string($value) && trim($value) !== '') {
                try {
                    return Carbon::parse($value, 'UTC')->timestamp;
                } catch (\Throwable) {
                    // Continue to the next candidate. Broker payloads are not poetry.
                }
            }
        }

        return null;
    }

    private function rawValue(array $payload, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = data_get($payload, $key);

            if ($value !== null) {
                return is_scalar($value) ? (string) $value : json_encode($value);
            }
        }

        return null;
    }

    private function brokerServer(array $payload): ?string
    {
        $server = data_get($payload, 'account.server')
            ?? $payload['server']
            ?? $payload['broker_server']
            ?? null;

        return $server ? (string) $server : null;
    }

    private function isSaneOffset(int $offsetMinutes): bool
    {
        return $offsetMinutes >= -14 * 60 && $offsetMinutes <= 14 * 60;
    }
}
