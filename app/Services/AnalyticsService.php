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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AnalyticsService
{
    public function __construct(
        private readonly TimezoneService $timezoneService
    ) {}

    /**
     * Cache duration in seconds (5 minutes).
     */
    protected const CACHE_DURATION = 300;

    /**
     * Cache tag prefix for user-specific cache.
     */
    protected const CACHE_TAG_PREFIX = 'user_analytics';

    /**
     * Get daily PnL data for chart.
     */
    public function getDailyPnl(int $userId, DateRange|string $range = DateRange::SEVEN_DAYS, ?int $portfolioId = null): array
    {
        // Convert string to enum if needed
        if (is_string($range)) {
            $range = DateRange::tryFrom($range) ?? DateRange::SEVEN_DAYS;
        }

        $portfolio = $this->resolvePortfolio($portfolioId);
        $nowUtc = CarbonImmutable::now('UTC');
        $brokerOffset = $this->brokerTimeResolver()->offsetHoursFor($portfolio, $nowUtc);
        $metricsTimezone = $this->brokerTimeResolver()->timezoneFor($portfolio, $nowUtc);
        $timezoneLabel = $this->brokerTimeResolver()->labelFor($portfolio, $nowUtc);
        $cacheSuffix = $this->brokerCacheSuffix($portfolio, $brokerOffset);

        $cacheKey = "user_{$userId}_daily_pnl_{$range->value}".($portfolioId ? "_p{$portfolioId}" : '').$cacheSuffix;
        $cacheTag = self::CACHE_TAG_PREFIX.':'.$userId;

        return CacheHelper::remember($cacheKey, self::CACHE_DURATION, function () use ($userId, $range, $portfolioId, $portfolio, $metricsTimezone, $brokerOffset, $timezoneLabel) {
            try {
                $endDate = Carbon::now($metricsTimezone);
                $startDate = $this->rangeStartDate($range, $metricsTimezone);

                $trades = Trade::where('user_id', $userId)
                    ->when($portfolioId, fn ($q) => $q->where('portfolio_id', $portfolioId))
                    ->where('status', 'closed')
                    ->whereBetween('closed_at', [
                        $startDate->copy()->setTimezone('UTC'),
                        $endDate->copy()->setTimezone('UTC'),
                    ])
                    ->get(['closed_at', 'profit_loss']);

                $labels = [];
                $data = [];
                $currentDate = $startDate->copy();

                // Group trades by broker profile date string.
                $groupedTrades = [];
                foreach ($trades as $t) {
                    $localDateStr = $this->utcToBrokerWallTime($portfolio, $t->closed_at)->format('Y-m-d');
                    if (! isset($groupedTrades[$localDateStr])) {
                        $groupedTrades[$localDateStr] = 0.0;
                    }
                    $groupedTrades[$localDateStr] += (float) $t->profit_loss;
                }

                while ($currentDate->format('Y-m-d') <= $endDate->format('Y-m-d')) {
                    $dateStr = $currentDate->format('Y-m-d');
                    $labels[] = $currentDate->format('M d');

                    $data[] = $groupedTrades[$dateStr] ?? 0.0;

                    $currentDate->addDay();
                }

                return [
                    'labels' => $labels,
                    'data' => $data,
                    'range' => $range->value,
                    'timezone' => [
                        'source' => 'broker',
                        'mode' => $this->brokerTimeResolver()->modeFor($portfolio),
                        'offset' => $brokerOffset,
                        'label' => $timezoneLabel,
                    ],
                ];
            } catch (\Exception $e) {
                Log::error('Failed to get daily PnL', [
                    'error' => $e->getMessage(),
                    'user_id' => $userId,
                ]);

                if (app()->environment('testing')) {
                    throw $e;
                }

                return ['labels' => [], 'data' => [], 'range' => $range->value];
            }
        }, [$cacheTag]);
    }

    /**
     * Get recently closed trades.
     */
    public function getRecentClosedTrades(int $userId, int $limit = 5, ?int $portfolioId = null): Collection
    {
        try {
            return Trade::with('portfolio')
                ->where('user_id', $userId)
                ->when($portfolioId, fn ($q) => $q->where('portfolio_id', $portfolioId))
                ->where('status', 'closed')
                ->orderBy('closed_at', 'desc')
                ->limit($limit)
                ->get();
        } catch (\Exception $e) {
            Log::error('Failed to get recent closed trades', [
                'error' => $e->getMessage(),
                'user_id' => $userId,
            ]);

            return new Collection;
        }
    }

    /**
     * Get basic analytics for dashboard.
     */
    public function getBasicAnalytics(int $userId, bool $isPro = false, ?int $portfolioId = null, DateRange|string $range = DateRange::SEVEN_DAYS): array
    {
        if (is_string($range)) {
            $range = DateRange::tryFrom($range) ?? DateRange::SEVEN_DAYS;
        }

        $portfolio = $this->resolvePortfolio($portfolioId);
        $nowUtc = CarbonImmutable::now('UTC');
        $brokerOffset = $this->brokerTimeResolver()->offsetHoursFor($portfolio, $nowUtc);
        $metricsTimezone = $this->brokerTimeResolver()->timezoneFor($portfolio, $nowUtc);
        $cacheSuffix = $this->brokerCacheSuffix($portfolio, $brokerOffset);

        $cacheKey = "user_{$userId}_basic_analytics_".($isPro ? 'pro' : 'free')."_{$range->value}".($portfolioId ? "_p{$portfolioId}" : '').$cacheSuffix;
        $cacheTag = self::CACHE_TAG_PREFIX.':'.$userId;

        return CacheHelper::remember($cacheKey, self::CACHE_DURATION, function () use ($userId, $range, $portfolioId, $metricsTimezone) {
            try {
                $endDate = Carbon::now($metricsTimezone);
                $startDate = $this->rangeStartDate($range, $metricsTimezone);

                // Use a DB-driver-aware expression for avg trade duration so that
                // SQLite (used in all in-memory tests) does not throw a QueryException
                // from the MySQL-only TIMESTAMPDIFF(), which was silently caught and
                // returned all-zeros for every analytics metric.
                $driver = DB::connection()->getDriverName();
                $avgTimeSql = match (true) {
                    in_array($driver, ['mysql', 'mariadb'], true)
                        => 'AVG(TIMESTAMPDIFF(SECOND, opened_at, closed_at))',
                    default
                        // SQLite: julianday returns days; multiply by 86 400 for seconds
                        => 'AVG(CAST((julianday(closed_at) - julianday(opened_at)) * 86400 AS INTEGER))',
                };

                $stats = Trade::where('user_id', $userId)
                    ->when($portfolioId, fn ($q) => $q->where('portfolio_id', $portfolioId))
                    ->where('status', 'closed')
                    ->whereBetween('closed_at', [
                        $startDate->copy()->setTimezone('UTC'),
                        $endDate->copy()->setTimezone('UTC'),
                    ])
                    ->selectRaw("
                        COUNT(*) as total_trades,
                        SUM(profit_loss) as total_pnl,
                        SUM(CASE WHEN profit_loss > 0 THEN 1 ELSE 0 END) as winning_trades,
                        SUM(CASE WHEN profit_loss < 0 THEN 1 ELSE 0 END) as losing_trades,
                        SUM(CASE WHEN profit_loss > 0 THEN profit_loss ELSE 0 END) as gross_profit,
                        SUM(CASE WHEN profit_loss < 0 THEN profit_loss ELSE 0 END) as gross_loss,
                        COALESCE(SUM(COALESCE(swap, 0) + COALESCE(commission, 0)), 0) as total_fees,
                        {$avgTimeSql} as avg_trade_time
                    ")
                    ->first();

                $totalTrades = (int) $stats->total_trades;

                if ($totalTrades === 0) {
                    return [
                        'range' => $range->value,
                        'total_trades' => 0,
                        'total_pnl' => 0.0,
                        'realized_pnl' => 0.0,
                        'winning_trades' => 0,
                        'losing_trades' => 0,
                        'win_rate' => 0.0,
                        'average_rr' => 0.0,
                        'profit_factor' => 0.0,
                        'expected_value' => 0.0,
                        'average_trade_time' => 0,
                        'total_fees' => 0.0,
                    ];
                }

                $totalPnL = (float) $stats->total_pnl;
                $winningTrades = (int) $stats->winning_trades;
                $losingTrades = (int) $stats->losing_trades;
                $grossProfit = (float) $stats->gross_profit;
                $grossLoss = abs((float) $stats->gross_loss);
                $totalFees = (float) $stats->total_fees;
                $avgTradeTime = (float) $stats->avg_trade_time;

                $totalWinsLosses = $winningTrades + $losingTrades;
                $winRate = $totalWinsLosses > 0 ? round(($winningTrades / $totalWinsLosses) * 100, 2) : 0.0;
                $profitFactor = $grossLoss > 0 ? round($grossProfit / $grossLoss, 2) : ($grossProfit > 0 ? 100 : 0); // Cap at 100 if no loss
                $expectedValue = round($totalPnL / $totalTrades, 2);

                return [
                    'range' => $range->value,
                    'total_trades' => $totalTrades,
                    'total_pnl' => $totalPnL,
                    'realized_pnl' => $totalPnL,
                    'winning_trades' => $winningTrades,
                    'losing_trades' => $losingTrades,
                    'win_rate' => $winRate,
                    'average_rr' => 0.0, // Placeholder as no column exists yet
                    'profit_factor' => $profitFactor,
                    'expected_value' => $expectedValue,
                    'average_trade_time' => (int) $avgTradeTime,
                    'total_fees' => $totalFees,
                ];
            } catch (\Exception $e) {
                Log::error('Failed to get basic analytics', [
                    'error' => $e->getMessage(),
                    'user_id' => $userId,
                ]);

                if (app()->environment('testing')) {
                    throw $e;
                }

                return [
                    'range' => $range->value,
                    'total_trades' => 0,
                    'total_pnl' => 0,
                    'realized_pnl' => 0,
                    'winning_trades' => 0,
                    'losing_trades' => 0,
                    'win_rate' => 0,
                    'average_rr' => 0,
                    'profit_factor' => 0,
                    'expected_value' => 0,
                    'average_trade_time' => 0,
                    'total_fees' => 0,
                ];
            }
        }, [$cacheTag]);
    }

    /**
     * Get intraday (today) hourly PnL progress.
     */
    public function getIntradayHourlyPnl(int $userId, ?int $portfolioId = null): array
    {
        try {
            $portfolio = $this->resolvePortfolio($portfolioId);
            $nowUtc = CarbonImmutable::now('UTC');
            $metricsTimezone = $this->brokerTimeResolver()->timezoneFor($portfolio, $nowUtc);
            $now = Carbon::now($metricsTimezone);
            $startOfDay = $now->copy()->startOfDay();

            $trades = Trade::where('user_id', $userId)
                ->when($portfolioId, fn ($q) => $q->where('portfolio_id', $portfolioId))
                ->where('status', 'closed')
                ->whereBetween('opened_at', [
                    $startOfDay->copy()->setTimezone('UTC'),
                    $now->copy()->setTimezone('UTC'),
                ])
                ->get(['opened_at', 'profit_loss']);

            $labels = [];
            $data = [];
            $runningSum = 0;

            // Group trades by broker profile hour.
            $hourlyPnl = array_fill(0, 24, 0.0);
            foreach ($trades as $t) {
                $localHour = $this->utcToBrokerWallTime($portfolio, $t->opened_at)->hour;
                $hourlyPnl[$localHour] += (float) $t->profit_loss;
            }

            // Fill up to the current broker hour.
            for ($h = 0; $h <= 23; $h++) {
                $labels[] = str_pad($h, 2, '0', STR_PAD_LEFT).':00';

                if ($h <= $now->hour) {
                    $pnl = $hourlyPnl[$h];
                    $runningSum += $pnl;
                    $data[] = round($runningSum, 2);
                } else {
                    // Future hours remain null so the line chart stops instead of dropping to 0.
                    $data[] = null;
                }
            }

            return [
                'labels' => $labels,
                'data' => $data,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get intraday hourly PnL', ['error' => $e->getMessage()]);

            return ['labels' => [], 'data' => []];
        }
    }

    protected function resolvePortfolio(?int $portfolioId): ?Portfolio
    {
        if (! $portfolioId) {
            return null;
        }

        return Portfolio::query()->find($portfolioId);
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
     * Clear analytics cache for a user, and optionally for a specific portfolio.
     *
     * On drivers that support tags (Redis, Memcached) this flushes the full
     * tag group in one shot. On tagless drivers (array, file — used in tests)
     * we explicitly forget every deterministic key variant, including per-portfolio
     * suffixes, so the test suite reliably exercises the invalidation path after
     * bootstrap or live sync completes.
     *
     * @param int       $userId      The user whose analytics caches should be cleared.
     * @param int|null  $portfolioId When provided, also forget the per-portfolio key
     *                               variants (e.g. after a single-portfolio sync).
     */
    public function clearCache(int $userId, ?int $portfolioId = null): void
    {
        $ranges = ['1d', '7d', '30d', '90d', '1y'];
        $offsets = range(-12, 14);

        // Base fallback keys (no portfolio suffix)
        $fallbackKeys = [
            "user_{$userId}_basic_analytics_free",
            "user_{$userId}_basic_analytics_pro",
        ];

        foreach ($ranges as $r) {
            $fallbackKeys[] = "user_{$userId}_daily_pnl_{$r}";
            $fallbackKeys[] = "user_{$userId}_basic_analytics_free_{$r}";
            $fallbackKeys[] = "user_{$userId}_basic_analytics_pro_{$r}";

            foreach ($offsets as $offset) {
                $fallbackKeys[] = "user_{$userId}_daily_pnl_{$r}_profilefixed_offset_offset{$offset}";
                $fallbackKeys[] = "user_{$userId}_daily_pnl_{$r}_profilenew_york_close_offset{$offset}";
                $fallbackKeys[] = "user_{$userId}_basic_analytics_free_{$r}_profilefixed_offset_offset{$offset}";
                $fallbackKeys[] = "user_{$userId}_basic_analytics_free_{$r}_profilenew_york_close_offset{$offset}";
                $fallbackKeys[] = "user_{$userId}_basic_analytics_pro_{$r}_profilefixed_offset_offset{$offset}";
                $fallbackKeys[] = "user_{$userId}_basic_analytics_pro_{$r}_profilenew_york_close_offset{$offset}";
            }
        }

        // Per-portfolio fallback keys (written when $portfolioId is passed to
        // getDailyPnl() / getBasicAnalytics() from the dashboard controller)
        if ($portfolioId !== null) {
            $fallbackKeys[] = "user_{$userId}_basic_analytics_free_p{$portfolioId}";
            $fallbackKeys[] = "user_{$userId}_basic_analytics_pro_p{$portfolioId}";

            foreach ($ranges as $r) {
                $fallbackKeys[] = "user_{$userId}_daily_pnl_{$r}_p{$portfolioId}";
                $fallbackKeys[] = "user_{$userId}_basic_analytics_free_{$r}_p{$portfolioId}";
                $fallbackKeys[] = "user_{$userId}_basic_analytics_pro_{$r}_p{$portfolioId}";

                foreach ($offsets as $offset) {
                    $fallbackKeys[] = "user_{$userId}_daily_pnl_{$r}_p{$portfolioId}_profilefixed_offset_offset{$offset}";
                    $fallbackKeys[] = "user_{$userId}_daily_pnl_{$r}_p{$portfolioId}_profilenew_york_close_offset{$offset}";
                    $fallbackKeys[] = "user_{$userId}_basic_analytics_free_{$r}_p{$portfolioId}_profilefixed_offset_offset{$offset}";
                    $fallbackKeys[] = "user_{$userId}_basic_analytics_free_{$r}_p{$portfolioId}_profilenew_york_close_offset{$offset}";
                    $fallbackKeys[] = "user_{$userId}_basic_analytics_pro_{$r}_p{$portfolioId}_profilefixed_offset_offset{$offset}";
                    $fallbackKeys[] = "user_{$userId}_basic_analytics_pro_{$r}_p{$portfolioId}_profilenew_york_close_offset{$offset}";
                }
            }
        }

        CacheHelper::flushTags(
            [self::CACHE_TAG_PREFIX.':'.$userId],
            $fallbackKeys
        );
    }
}
