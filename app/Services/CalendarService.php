<?php

namespace App\Services;

use App\Helpers\CacheHelper;
use App\Models\JournalEntry;
use App\Models\Portfolio;
use App\Models\Trade;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class CalendarService
{
    protected const CACHE_DURATION = 300;

    protected const CACHE_TAG_PREFIX = 'user_calendar';

    /** Valid date-basis values. */
    protected const VALID_BASES = ['opened_at', 'closed_at'];

    public function __construct(
        private readonly TimezoneService $timezoneService
    ) {}

    /**
     * Get trading calendar events for a user.
     *
     * @param  string  $dateBasis  'opened_at' (Trade Entry Date) or 'closed_at' (Realized PnL Date)
     */
    public function getEvents(int $userId, ?int $portfolioId = null, string $dateBasis = 'opened_at'): array
    {
        // Sanitise — never trust caller blindly.
        $dateBasis = in_array($dateBasis, self::VALID_BASES, true) ? $dateBasis : 'opened_at';

        $displayTimezone = $this->resolveDisplayTimezone($portfolioId);
        $cacheKey = $this->eventsCacheKey($userId, $portfolioId, $dateBasis, $displayTimezone);
        $cacheTag = self::CACHE_TAG_PREFIX.':'.$userId;

        return CacheHelper::remember($cacheKey, self::CACHE_DURATION, function () use ($userId, $portfolioId, $dateBasis, $displayTimezone) {
            try {
                $dailyNotes = JournalEntry::where('user_id', $userId)
                    ->where('type', 'daily_note')
                    ->get(['entry_date'])
                    ->map(fn ($entry) => $entry->entry_date ? Carbon::parse($entry->entry_date)->toDateString() : null)
                    ->filter()
                    ->flip()
                    ->toArray();

                // Intentional: fetch the entire closed-trade history for this user/portfolio.
                //
                // The dashboard calendar lets the user navigate freely between years (yearly
                // view) and months (monthly view).  If we scoped the query to a single year
                // the user could not see trades from previous years without triggering a new
                // backend request — which is not wired today.  Scoping to "current year" would
                // also break when the user presses the back-arrow on the yearly calendar.
                //
                // Performance is acceptable because:
                //   • Results are cached for CACHE_DURATION (5 minutes) per user × portfolio ×
                //     date-basis × timezone, keyed via eventsCacheKey().
                //   • Only three lightweight columns are selected (opened_at, closed_at, profit_loss).
                //   • Typical active portfolios have a few thousand trades at most; the in-PHP
                //     grouping loop is O(n) and negligible at that scale.
                //
                // If a portfolio ever grows to tens of thousands of trades, consider adding a
                // DB-side GROUP BY DATE(CONVERT_TZ(…)) via a raw query and removing the PHP loop.
                $trades = Trade::where('user_id', $userId)
                    ->when($portfolioId, fn ($q) => $q->where('portfolio_id', $portfolioId))
                    ->where('status', 'closed')
                    ->whereNotNull('opened_at')
                    ->whereNotNull('closed_at')
                    ->get(['opened_at', 'closed_at', 'profit_loss']);

                $grouped = [];
                foreach ($trades as $trade) {
                    // Group by whichever timestamp the caller requested, in display TZ.
                    $eventDate = $trade->{$dateBasis}->copy()->setTimezone($displayTimezone)->toDateString();

                    if (! isset($grouped[$eventDate])) {
                        $grouped[$eventDate] = [
                            'pnl' => 0.0,
                            'trades_count' => 0,
                            'win_count' => 0,
                            'loss_count' => 0,
                        ];
                    }

                    $pnl = (float) $trade->profit_loss;
                    $grouped[$eventDate]['pnl'] += $pnl;
                    $grouped[$eventDate]['trades_count']++;

                    if ($pnl > 0) {
                        $grouped[$eventDate]['win_count']++;
                    } elseif ($pnl < 0) {
                        $grouped[$eventDate]['loss_count']++;
                    }
                }

                $events = [];
                foreach ($grouped as $date => $data) {
                    $events[] = [
                        'id' => $date,
                        'title' => ($data['pnl'] >= 0 ? '+' : '').number_format($data['pnl'], 2),
                        'start' => $date,
                        'allDay' => true,
                        'extendedProps' => [
                            'pnl' => (float) $data['pnl'],
                            'count' => (int) $data['trades_count'],
                            'win_count' => (int) $data['win_count'],
                            'loss_count' => (int) $data['loss_count'],
                            'has_daily_note' => isset($dailyNotes[$date]),
                            'date_basis' => $dateBasis,
                            'display_timezone' => $displayTimezone,
                        ],
                    ];
                }

                return $events;
            } catch (\Exception $e) {
                Log::error('Failed to get calendar events', [
                    'error' => $e->getMessage(),
                    'user_id' => $userId,
                    'portfolio_id' => $portfolioId,
                    'display_timezone' => $displayTimezone,
                    'date_basis' => $dateBasis,
                ]);

                return [];
            }
        }, [$cacheTag]);
    }

    /**
     * Get weekly summary stats for a specific month.
     */
    public function getWeeklyStats(int $userId, int $year, int $month, ?int $portfolioId = null): array
    {
        $displayTimezone = $this->resolveDisplayTimezone($portfolioId);
        $cacheKey = "user_{$userId}_weekly_stats_{$year}_{$month}_".($portfolioId ?? 'all').$this->timezoneCacheSuffix($displayTimezone);
        $cacheTag = self::CACHE_TAG_PREFIX.':'.$userId;

        return CacheHelper::remember($cacheKey, self::CACHE_DURATION, function () use ($userId, $year, $month, $portfolioId, $displayTimezone) {
            try {
                $startDate = Carbon::now($displayTimezone)->setYear($year)->setMonth($month + 1)->startOfMonth();
                $endDate = $startDate->copy()->endOfMonth();

                $trades = Trade::where('user_id', $userId)
                    ->when($portfolioId, fn ($q) => $q->where('portfolio_id', $portfolioId))
                    ->where('status', 'closed')
                    ->whereBetween('closed_at', [
                        $startDate->copy()->setTimezone('UTC'),
                        $endDate->copy()->setTimezone('UTC'),
                    ])
                    ->get();

                $weeks = [];
                $currentDate = $startDate->copy();
                $weekNum = 1;
                $weekLabels = ['First Week', 'Second Week', 'Third Week', 'Fourth Week', 'Fifth Week', 'Sixth Week'];

                while ($currentDate <= $endDate) {
                    $weekStart = $currentDate->copy()->startOfDay();
                    $weekEnd = $currentDate->copy()->endOfWeek();

                    if ($weekEnd > $endDate) {
                        $weekEnd = $endDate->copy()->endOfDay();
                    } else {
                        $weekEnd = $weekEnd->endOfDay();
                    }

                    $weekTrades = $trades->filter(function ($trade) use ($weekStart, $weekEnd, $displayTimezone) {
                        $displayTime = $trade->closed_at->copy()->setTimezone($displayTimezone);

                        return $displayTime >= $weekStart && $displayTime <= $weekEnd;
                    });

                    $label = $weekLabels[$weekNum - 1] ?? "Week {$weekNum}";
                    $weeks[] = $this->calculateStats($label, $weekTrades);

                    $currentDate = $weekEnd->copy()->startOfDay()->addDay();
                    $weekNum++;
                }

                if (! empty($weeks)) {
                    $weeks[] = $this->calculateStats('Average', $trades, true, count($weeks));
                    $weeks[] = $this->calculateStats('Total', $trades);
                }

                return $weeks;
            } catch (\Exception $e) {
                Log::error('Failed to get weekly stats', [
                    'error' => $e->getMessage(),
                    'display_timezone' => $displayTimezone,
                ]);

                return [];
            }
        }, [$cacheTag]);
    }

    protected function calculateStats(string $label, Collection $trades, bool $isAverage = false, int $weekCount = 1): array
    {
        $count = $trades->count();
        if ($count === 0) {
            return [
                'week' => $label,
                'label' => $label,
                'trades' => '-',
                'win_rate' => '-',
                'avg_gain' => '-',
                'avg_loss' => '-',
                'biggest_gain' => '-',
                'biggest_loss' => '-',
                'pnl' => '-',
            ];
        }

        $wins = $trades->filter(fn ($trade) => $trade->profit_loss > 0);
        $losses = $trades->filter(fn ($trade) => $trade->profit_loss < 0);
        $totalPnl = (float) $trades->sum('profit_loss');
        $divisor = $isAverage ? $weekCount : 1;

        return [
            'week' => $label,
            'label' => $label,
            'trades' => round($count / $divisor, 1),
            'win_rate' => round(($wins->count() / $count) * 100, 1).'%',
            'avg_gain' => $wins->count() > 0 ? number_format($wins->avg('profit_loss'), 2) : '0.00',
            'avg_loss' => $losses->count() > 0 ? number_format(abs($losses->avg('profit_loss')), 2) : '0.00',
            'biggest_gain' => $wins->count() > 0 ? number_format($wins->max('profit_loss'), 2) : '0.00',
            'biggest_loss' => $losses->count() > 0 ? number_format(abs($losses->min('profit_loss')), 2) : '0.00',
            'pnl' => number_format($totalPnl / $divisor, 2),
        ];
    }

    /**
     * Get monthly summary stats for a specific year.
     */
    public function getYearlyMonthlyStats(int $userId, int $year, ?int $portfolioId = null): array
    {
        $displayTimezone = $this->resolveDisplayTimezone($portfolioId);
        $cacheKey = "user_{$userId}_yearly_monthly_stats_{$year}_".($portfolioId ?? 'all').$this->timezoneCacheSuffix($displayTimezone);
        $cacheTag = self::CACHE_TAG_PREFIX.':'.$userId;

        return CacheHelper::remember($cacheKey, self::CACHE_DURATION, function () use ($userId, $year, $portfolioId, $displayTimezone) {
            try {
                $startDate = Carbon::now($displayTimezone)->setYear($year)->startOfYear();
                $endDate = $startDate->copy()->endOfYear();

                $trades = Trade::where('user_id', $userId)
                    ->when($portfolioId, fn ($q) => $q->where('portfolio_id', $portfolioId))
                    ->where('status', 'closed')
                    ->whereBetween('closed_at', [
                        $startDate->copy()->setTimezone('UTC'),
                        $endDate->copy()->setTimezone('UTC'),
                    ])
                    ->get();

                $months = [
                    'January', 'February', 'March', 'April', 'May', 'June',
                    'July', 'August', 'September', 'October', 'November', 'December',
                ];
                $stats = [];

                foreach ($months as $index => $label) {
                    $monthTrades = $trades->filter(function ($trade) use ($index, $displayTimezone) {
                        $displayTime = $trade->closed_at->copy()->setTimezone($displayTimezone);

                        return $displayTime->month === ($index + 1);
                    });

                    $stats[] = $this->calculateStats($label, $monthTrades);
                }

                $stats[] = $this->calculateStats('Total', $trades);

                return $stats;
            } catch (\Exception $e) {
                Log::error('Failed to get yearly monthly stats', [
                    'error' => $e->getMessage(),
                    'display_timezone' => $displayTimezone,
                ]);

                return [];
            }
        }, [$cacheTag]);
    }

    /**
     * Clear calendar caches for a user and optional portfolio.
     * Clears keys for both date-basis variants so a stale entry cannot survive.
     */
    public function clearCache(int $userId, ?int $portfolioId = null): void
    {
        $year = now()->year;
        $tz = $this->resolveDisplayTimezone($portfolioId);
        $tzSuffix = $this->timezoneCacheSuffix($tz);

        // Build the list of portfolio scopes to invalidate.
        // Always clear the "all portfolios" aggregate key; also clear the specific
        // portfolio scope when one is provided.
        $scopes = ['all'];
        if ($portfolioId) {
            $scopes[] = (string) $portfolioId;
        }

        $keys = [];

        foreach ($scopes as $scope) {
            $pid = $scope === 'all' ? null : (int) $scope;

            // New-style keys: one per basis variant
            foreach (self::VALID_BASES as $basis) {
                $keys[] = $this->eventsCacheKey($userId, $pid, $basis, $tz);
            }

            // Legacy keys written before the date-basis patch (no basis segment)
            $keys[] = "user_{$userId}_calendar_events_{$scope}";
            $keys[] = "user_{$userId}_calendar_events_{$scope}{$tzSuffix}";
        }

        for ($month = 0; $month < 12; $month++) {
            foreach ($scopes as $scope) {
                $keys[] = "user_{$userId}_weekly_stats_{$year}_{$month}_{$scope}";
                $keys[] = "user_{$userId}_weekly_stats_{$year}_{$month}_{$scope}{$tzSuffix}";
            }
        }

        foreach ($scopes as $scope) {
            $keys[] = "user_{$userId}_yearly_monthly_stats_{$year}_{$scope}";
            $keys[] = "user_{$userId}_yearly_monthly_stats_{$year}_{$scope}{$tzSuffix}";
        }

        CacheHelper::flushTags(
            [self::CACHE_TAG_PREFIX.':'.$userId],
            array_values(array_unique($keys))
        );
    }

    protected function resolveDisplayTimezone(?int $portfolioId): string
    {
        if (! $portfolioId) {
            return 'Asia/Jakarta';
        }

        $timezone = Portfolio::query()->whereKey($portfolioId)->value('display_timezone') ?: 'Asia/Jakarta';

        return in_array($timezone, timezone_identifiers_list(), true)
            ? $timezone
            : 'Asia/Jakarta';
    }

    protected function timezoneCacheSuffix(string $timezone): string
    {
        return '_tz'.substr(md5($timezone), 0, 10);
    }

    /**
     * Build a deterministic cache key for getEvents().
     */
    protected function eventsCacheKey(int $userId, ?int $portfolioId, string $dateBasis, string $displayTimezone): string
    {
        $scope = $portfolioId ?? 'all';

        return "user_{$userId}_calendar_events_{$scope}_basis_{$dateBasis}".$this->timezoneCacheSuffix($displayTimezone);
    }
}
