<?php

namespace App\Services;

use App\Enums\DateRange;
use App\Helpers\CacheHelper;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Services\MetaTrader\BrokerTimeResolver;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonTimeZone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class TimeMetricsService
{
    /**
     * Cache duration in seconds (5 minutes).
     */
    protected const CACHE_DURATION = 300;

    /**
     * Cache tag prefix for user-specific cache.
     */
    protected const CACHE_TAG_PREFIX = 'user_time_metrics';

    public function getTimeMetrics(int $userId, ?int $portfolioId = null, DateRange|string $range = DateRange::SEVEN_DAYS): array
    {
        if (is_string($range)) {
            $range = DateRange::tryFrom($range) ?? DateRange::SEVEN_DAYS;
        }

        $portfolio = $this->resolvePortfolio($portfolioId);
        $nowUtc = CarbonImmutable::now('UTC');
        $brokerOffset = $this->brokerTimeResolver()->offsetHoursFor($portfolio, $nowUtc);
        $metricsTimezone = $this->brokerTimeResolver()->timezoneFor($portfolio, $nowUtc);
        $timezoneLabel = $this->brokerTimeResolver()->labelFor($portfolio, $nowUtc);
        $cacheSuffix = $this->brokerCacheSuffix($portfolio, $brokerOffset);

        $cacheKey = "user_{$userId}_time_metrics_{$range->value}".($portfolioId ? "_p{$portfolioId}" : '').$cacheSuffix;
        $cacheTag = self::CACHE_TAG_PREFIX.':'.$userId;

        return CacheHelper::remember($cacheKey, self::CACHE_DURATION, function () use ($userId, $portfolioId, $portfolio, $range, $brokerOffset, $metricsTimezone, $timezoneLabel) {
            try {
                $endDate = Carbon::now($metricsTimezone);
                $startDate = $this->rangeStartDate($range, $metricsTimezone);

                $trades = Trade::where('user_id', $userId)
                    ->when($portfolioId, fn ($q) => $q->where('portfolio_id', $portfolioId))
                    ->where('status', 'closed')
                    ->whereNotNull('opened_at')
                    ->whereNotNull('closed_at')
                    ->whereBetween('closed_at', [
                        $startDate->copy()->setTimezone('UTC'),
                        $endDate->copy()->setTimezone('UTC'),
                    ])
                    ->get();

                if ($trades->isEmpty()) {
                    return $this->getEmptyTimeMetrics($range, $brokerOffset, $timezoneLabel, $this->brokerTimeResolver()->modeFor($portfolio));
                }

                // 1. Win-rate By Duration
                $intraday = $trades->filter(function ($t) {
                    return $t->closed_at->getTimestamp() - $t->opened_at->getTimestamp() <= 86400;
                });
                $multiday = $trades->filter(function ($t) {
                    return $t->closed_at->getTimestamp() - $t->opened_at->getTimestamp() > 86400;
                });

                // 2. Avg Hold Time By Result & Side
                $wins = $trades->filter(fn ($t) => $t->profit_loss > 0);
                $losses = $trades->filter(fn ($t) => $t->profit_loss < 0);
                $longs = $trades->filter(fn ($t) => $t->type === 'buy');
                $shorts = $trades->filter(fn ($t) => $t->type === 'sell');
                $intradayWinRate = $this->calculateWinRate($intraday);
                $multidayWinRate = $this->calculateWinRate($multiday);
                $winsCount = $this->countTradeGroup($wins);
                $lossesCount = $this->countTradeGroup($losses);
                $longsCount = $this->countTradeGroup($longs);
                $shortsCount = $this->countTradeGroup($shorts);

                // 3. Day of Week & Hour of Day (Grouped in broker/server profile time)
                $dowLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                $carbonToDisplayIndex = [
                    0 => 6, // Sunday
                    1 => 0, // Monday
                    2 => 1, // Tuesday
                    3 => 2, // Wednesday
                    4 => 3, // Thursday
                    5 => 4, // Friday
                    6 => 5, // Saturday
                ];

                $dowPnl = array_fill(0, 7, 0.0);
                $dowCount = array_fill(0, 7, 0);

                $hodPnl = array_fill(0, 24, 0.0);
                $hodCount = array_fill(0, 24, 0);
                $hodWins = array_fill(0, 24, 0);

                foreach ($trades as $t) {
                    $brokerOpenedAt = $this->utcToBrokerWallTime($portfolio, $t->opened_at);

                    // Day of Week
                    $carbonDow = $brokerOpenedAt->dayOfWeek;
                    $displayDowIdx = $carbonToDisplayIndex[$carbonDow];
                    $dowPnl[$displayDowIdx] += (float) $t->profit_loss;
                    $dowCount[$displayDowIdx]++;

                    // Hour of Day
                    $hour = $brokerOpenedAt->hour;
                    $hodPnl[$hour] += (float) $t->profit_loss;
                    $hodCount[$hour]++;
                    if ($t->profit_loss > 0) {
                        $hodWins[$hour]++;
                    }
                }

                // Format DOW values
                foreach ($dowPnl as $k => $val) {
                    $dowPnl[$k] = round($val, 2);
                }

                // Format HOD values
                $hodLabels = [];
                $hodPnlProcessed = [];
                $hodCountProcessed = [];
                $hodWinRate = [];
                $hodAvgPnl = [];

                for ($h = 0; $h < 24; $h++) {
                    $hodLabels[] = str_pad($h, 2, '0', STR_PAD_LEFT).':00';
                    $hPnl = $hodPnl[$h];
                    $hCount = $hodCount[$h];
                    $hWins = $hodWins[$h];

                    $hodPnlProcessed[] = round($hPnl, 2);
                    $hodCountProcessed[] = $hCount;
                    $hodWinRate[] = $hCount > 0 ? round(($hWins / $hCount) * 100, 1) : 0;
                    $hodAvgPnl[] = $hCount > 0 ? round($hPnl / $hCount, 2) : 0;
                }

                return [
                    'range' => $range->value,
                    'timezone' => [
                        'source' => 'broker',
                        'mode' => $this->brokerTimeResolver()->modeFor($portfolio),
                        'offset' => $brokerOffset,
                        'label' => $timezoneLabel,
                    ],
                    'winRateByDuration' => [
                        ['label' => 'Intraday', 'value' => $intradayWinRate, 'color' => 'bg-indigo-500'],
                        ['label' => 'Multiday', 'value' => $multidayWinRate, 'color' => 'bg-slate-400'],
                    ],
                    'avgHoldTimeByResult' => [
                        ['label' => 'Wins', 'value' => $winsCount > 0 ? $this->formatDuration($this->averageDurationSeconds($wins)) : '0s', 'color' => 'bg-emerald-500', 'percent' => 100],
                        ['label' => 'Losses', 'value' => $lossesCount > 0 ? $this->formatDuration($this->averageDurationSeconds($losses)) : '0s', 'color' => 'bg-rose-500', 'percent' => 70],
                    ],
                    'avgHoldTimeBySide' => [
                        ['label' => 'Longs', 'value' => $longsCount > 0 ? $this->formatDuration($this->averageDurationSeconds($longs)) : '0s', 'color' => 'bg-indigo-400', 'percent' => 80],
                        ['label' => 'Shorts', 'value' => $shortsCount > 0 ? $this->formatDuration($this->averageDurationSeconds($shorts)) : '0s', 'color' => 'bg-indigo-600', 'percent' => 90],
                    ],
                    'dayOfWeek' => ['pnl' => $dowPnl, 'trades' => $dowCount, 'labels' => $dowLabels],
                    'hourOfDay' => [
                        'pnl' => $hodPnlProcessed,
                        'trades' => $hodCountProcessed,
                        'winRate' => $hodWinRate,
                        'avgPnl' => $hodAvgPnl,
                        'labels' => $hodLabels,
                    ],
                ];
            } catch (\Exception $e) {
                Log::error('Failed to get time metrics', [
                    'error' => $e->getMessage(),
                    'user_id' => $userId,
                ]);

                return $this->getEmptyTimeMetrics($range, $brokerOffset, $timezoneLabel, $this->brokerTimeResolver()->modeFor($portfolio));
            }
        }, [$cacheTag]);
    }

    /**
     * Get empty structure for time metrics.
     */
    public function getEmptyTimeMetrics(DateRange|string $range = DateRange::SEVEN_DAYS, int $brokerOffset = 0, ?string $timezoneLabel = null, string $brokerMode = BrokerTimeResolver::MODE_FIXED_OFFSET): array
    {
        if (is_string($range)) {
            $range = DateRange::tryFrom($range) ?? DateRange::SEVEN_DAYS;
        }

        return [
            'range' => $range->value,
            'timezone' => [
                'source' => 'broker',
                'mode' => $brokerMode,
                'offset' => $brokerOffset,
                'label' => $timezoneLabel ?? $this->formatTimezoneLabel($brokerOffset),
            ],
            'winRateByDuration' => [
                ['label' => 'Intraday', 'value' => 0, 'color' => 'bg-indigo-500'],
                ['label' => 'Multiday', 'value' => 0, 'color' => 'bg-slate-400'],
            ],
            'avgHoldTimeByResult' => [
                ['label' => 'Wins', 'value' => '0s', 'color' => 'bg-emerald-500', 'percent' => 0],
                ['label' => 'Losses', 'value' => '0s', 'color' => 'bg-rose-500', 'percent' => 0],
            ],
            'avgHoldTimeBySide' => [
                ['label' => 'Longs', 'value' => '0s', 'color' => 'bg-indigo-400', 'percent' => 0],
                ['label' => 'Shorts', 'value' => '0s', 'color' => 'bg-indigo-600', 'percent' => 0],
            ],
            'dayOfWeek' => ['pnl' => [0, 0, 0, 0, 0, 0, 0], 'trades' => [0, 0, 0, 0, 0, 0, 0], 'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']],
            'hourOfDay' => [
                'pnl' => array_fill(0, 24, 0),
                'trades' => array_fill(0, 24, 0),
                'winRate' => array_fill(0, 24, 0),
                'avgPnl' => array_fill(0, 24, 0),
                'labels' => array_map(fn ($h) => str_pad($h, 2, '0', STR_PAD_LEFT).':00', range(0, 23)),
            ],
        ];
    }

    /**
     * Normalize a grouped trade result to a collection.
     */
    protected function normalizeTradeGroup(mixed $group): Collection
    {
        if ($group instanceof Collection) {
            return $group;
        }

        if (is_iterable($group)) {
            return collect($group);
        }

        return collect();
    }

    /**
     * Count the trades in a grouped result safely.
     */
    protected function countTradeGroup(mixed $group): int
    {
        return $this->normalizeTradeGroup($group)->count();
    }

    /**
     * Calculate win rate for a grouped result safely.
     */
    protected function calculateWinRate(mixed $group): int
    {
        $collection = $this->normalizeTradeGroup($group);
        $count = $collection->count();

        if ($count === 0) {
            return 0;
        }

        $winningCount = $collection->filter(
            fn ($trade) => (float) data_get($trade, 'profit_loss', 0) > 0
        )->count();

        return (int) round(($winningCount / $count) * 100);
    }

    /**
     * Calculate average hold duration in seconds for a grouped result safely.
     */
    protected function averageDurationSeconds(mixed $group): int
    {
        $collection = $this->normalizeTradeGroup($group);

        if ($collection->isEmpty()) {
            return 0;
        }

        $average = $collection->avg(function ($trade) {
            $openedAt = data_get($trade, 'opened_at');
            $closedAt = data_get($trade, 'closed_at');

            if (! $openedAt || ! $closedAt) {
                return 0;
            }

            if (! method_exists($openedAt, 'getTimestamp') || ! method_exists($closedAt, 'getTimestamp')) {
                return 0;
            }

            return $closedAt->getTimestamp() - $openedAt->getTimestamp();
        });

        return (int) round((float) ($average ?? 0));
    }

    /**
     * Format seconds into readable string.
     */
    protected function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds.'s';
        }
        if ($seconds < 3600) {
            return floor($seconds / 60).'m';
        }
        if ($seconds < 86400) {
            return floor($seconds / 3600).'h '.floor(($seconds % 3600) / 60).'m';
        }

        return floor($seconds / 86400).'d '.floor(($seconds % 86400) / 3600).'h';
    }

    protected function resolveBrokerOffset(?int $portfolioId): int
    {
        $portfolio = $this->resolvePortfolio($portfolioId);

        return $this->brokerTimeResolver()->offsetHoursFor($portfolio, CarbonImmutable::now('UTC'));
    }

    protected function resolvePortfolio(?int $portfolioId): ?Portfolio
    {
        if (! $portfolioId) {
            return null;
        }

        return Portfolio::query()->find($portfolioId);
    }

    protected function timezoneFromOffset(int $offset): CarbonTimeZone
    {
        return new CarbonTimeZone(sprintf('%+03d:00', $offset));
    }

    protected function formatTimezoneLabel(int $offset): string
    {
        if ($offset === 0) {
            return 'UTC';
        }

        return sprintf('UTC%+d', $offset);
    }

    protected function rangeStartDate(DateRange $range, CarbonTimeZone $timezone): Carbon
    {
        $now = Carbon::now($timezone);

        return match ($range) {
            DateRange::ONE_DAY => $now->copy()->subDay()->startOfDay(),
            DateRange::SEVEN_DAYS => $now->copy()->subDays(7)->startOfDay(),
            DateRange::THIRTY_DAYS => $now->copy()->subDays(30)->startOfDay(),
            DateRange::NINETY_DAYS => $now->copy()->subDays(90)->startOfDay(),
            DateRange::ONE_YEAR => $now->copy()->subYear()->startOfDay(),
        };
    }

    protected function utcToBrokerWallTime(?Portfolio $portfolio, Carbon $utcTime): Carbon
    {
        $brokerTime = $this->brokerTimeResolver()->utcToBrokerTime(
            $portfolio,
            CarbonImmutable::instance($utcTime->copy()->setTimezone('UTC'))
        );

        return Carbon::createFromTimestampUTC($brokerTime->getTimestamp());
    }

    protected function brokerCacheSuffix(?Portfolio $portfolio, int $currentOffset): string
    {
        $mode = $this->brokerTimeResolver()->modeFor($portfolio);

        return "_profile{$mode}_offset{$currentOffset}";
    }

    protected function brokerTimeResolver(): BrokerTimeResolver
    {
        return app(BrokerTimeResolver::class);
    }

    /**
     * Clear cache for a user.
     *
     * On drivers that support tags (Redis, Memcached) this flushes the full
     * tag group. On tagless drivers (array, file) we fall back to forgetting
     * deterministic keys. Portfolio-scoped variants expire via TTL.
     */
    public function clearCache(int $userId, ?int $portfolioId = null): void
    {
        $ranges = ['1d', '7d', '30d', '90d', '1y'];
        $offsets = range(-12, 14);
        $keys = ["user_{$userId}_time_metrics"];

        foreach ($ranges as $range) {
            $keys[] = "user_{$userId}_time_metrics_{$range}";

            foreach ($offsets as $offset) {
                $keys[] = "user_{$userId}_time_metrics_{$range}_tz{$offset}";
                $keys[] = "user_{$userId}_time_metrics_{$range}_profilefixed_offset_offset{$offset}";
                $keys[] = "user_{$userId}_time_metrics_{$range}_profilenew_york_close_offset{$offset}";
            }
        }

        if ($portfolioId) {
            $keys[] = "user_{$userId}_time_metrics_p{$portfolioId}";

            foreach ($ranges as $range) {
                $keys[] = "user_{$userId}_time_metrics_{$range}_p{$portfolioId}";

                foreach ($offsets as $offset) {
                    $keys[] = "user_{$userId}_time_metrics_{$range}_p{$portfolioId}_tz{$offset}";
                    $keys[] = "user_{$userId}_time_metrics_{$range}_p{$portfolioId}_profilefixed_offset_offset{$offset}";
                    $keys[] = "user_{$userId}_time_metrics_{$range}_p{$portfolioId}_profilenew_york_close_offset{$offset}";
                }
            }
        }

        CacheHelper::flushTags(
            [self::CACHE_TAG_PREFIX.':'.$userId],
            $keys
        );
    }
}
