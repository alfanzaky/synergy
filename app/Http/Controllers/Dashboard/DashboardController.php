<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\DashboardIndexRequest;
use App\Http\Resources\DashboardSummaryResource;
use App\Http\Resources\TradeResource;
use App\Models\JournalEntry;
use App\Models\Portfolio;
use App\Services\AnalyticsService;
use App\Services\CalendarService;
use App\Services\PortfolioService;
use App\Services\TimeMetricsService;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private PortfolioService $portfolioService,
        private AnalyticsService $analyticsService,
        private TimeMetricsService $timeMetricsService,
        private CalendarService $calendarService
    ) {}

    public function index(DashboardIndexRequest $request): Response
    {
        $user = $request->user();

        $portfolioId = $request->validated('portfolio_id');
        $portfolio = $portfolioId
            ? $user->portfolios()->find($portfolioId)
            : $this->portfolioService->getDefaultPortfolio($user->id);

        if (! $portfolio) {
            if ($user->portfolios()->exists()) {
                $portfolio = $user->portfolios()->first();
                $user->portfolios()->update(['is_default' => false]);
                $portfolio->update(['is_default' => true]);
            } else {
                $portfolio = $this->portfolioService->createDefaultPortfolio($user);
            }
        }

        $this->authorize('view', $portfolio);

        // Resolve the portfolio display timezone once — all date calculations below use it.
        $displayTimezone = $portfolio?->display_timezone ?: 'Asia/Jakarta';
        $displayNow = now($displayTimezone);

        $calendarDateBasis = $request->getCalendarDateBasis();

        $range = $request->getRange();
        $summary = $this->portfolioService->getDashboardSummary($user->id, $portfolio?->id);
        $dailyPnl = $this->analyticsService->getDailyPnl($user->id, $range, $portfolio?->id);
        $analytics = $this->analyticsService->getBasicAnalytics($user->id, $user->isPro(), $portfolio?->id, $range);

        $pendingReviewQuery = $user->trades()
            ->with('portfolio')
            ->closed()
            ->when($portfolio?->id, fn ($query) => $query->where('portfolio_id', $portfolio->id))
            ->whereDoesntHave('journalEntries', fn ($query) => $query->where('type', 'trade_review'));

        $pendingReviewCount = (clone $pendingReviewQuery)->count();
        $latestPendingReviewTrade = (clone $pendingReviewQuery)->orderByDesc('closed_at')->first();

        // Use the portfolio display timezone to determine "today" — avoids mismatches
        // when the server clock is UTC and the user's timezone is ahead (e.g. Asia/Jakarta UTC+7).
        $hasDailyReviewToday = JournalEntry::where('user_id', $user->id)
            ->where('type', 'daily_note')
            ->whereDate('entry_date', $displayNow->toDateString())
            ->exists();

        return Inertia::render('Dashboard/Dashboard', [
            'activePortfolio' => $portfolio,
            'summary' => new DashboardSummaryResource($summary),
            'filters' => [
                'range' => $range,
            ],
            // Expose display timezone and the active calendar date basis to the frontend
            // so TradingCalendar can show the correct label and initialise to the right month.
            'displayTimezone' => $displayTimezone,
            'calendarDateBasis' => $calendarDateBasis,
            'dailyPnl' => Inertia::defer(fn () => $dailyPnl),
            'analytics' => Inertia::defer(fn () => $analytics),
            'intradayPnl' => Inertia::defer(fn () => $this->analyticsService->getIntradayHourlyPnl($user->id, $portfolio?->id)),
            'timeMetrics' => Inertia::defer(fn () => $this->timeMetricsService->getTimeMetrics($user->id, $portfolio?->id, $range)),
            'calendarEvents' => Inertia::defer(fn () => $this->calendarService->getEvents(
                $user->id,
                $portfolio?->id,
                $calendarDateBasis
            )),
            // Use the portfolio display timezone for year/month defaults so users in
            // timezones ahead of UTC (e.g. Asia/Jakarta at midnight) see the correct period.
            'weeklyStats' => Inertia::defer(fn () => $this->calendarService->getWeeklyStats(
                $user->id,
                $displayNow->year,
                $displayNow->month - 1,
                $portfolio?->id
            )),
            'monthlyStats' => Inertia::defer(fn () => $this->calendarService->getYearlyMonthlyStats(
                $user->id,
                $displayNow->year,
                $portfolio?->id
            )),
            'journalWorkflow' => [
                'pending_review_count' => $pendingReviewCount,
                'latest_pending_trade' => $latestPendingReviewTrade ? new TradeResource($latestPendingReviewTrade) : null,
                'needs_daily_review' => ! $hasDailyReviewToday,
            ],
            'mt5Health' => $this->buildMt5Health($portfolio),
            'onboarding' => $this->buildOnboardingState($request, $portfolio),
        ]);
    }


    private function buildOnboardingState(DashboardIndexRequest $request, ?Portfolio $portfolio): array
    {
        $brokerTimezone = (int) ($portfolio?->broker_timezone ?? 0);
        $brokerTimezoneMode = (string) ($portfolio?->broker_timezone_mode ?? 'fixed_offset');
        $brokerTimezoneOffset = (int) ($portfolio?->broker_timezone_offset ?? $brokerTimezone);
        $shouldShowWelcome = (bool) $request->session()->pull('show_timezone_welcome', false);
        $isDefaultFixedUtc = $brokerTimezoneMode === 'fixed_offset' && $brokerTimezoneOffset === 0;

        return [
            'show_broker_timezone_welcome' => $shouldShowWelcome && $portfolio !== null && $isDefaultFixedUtc,
            'portfolio_id' => $portfolio?->id,
            'portfolio_name' => $portfolio?->name,
            'broker_timezone' => $brokerTimezone,
            'broker_timezone_mode' => $brokerTimezoneMode,
            'broker_timezone_offset' => $brokerTimezoneOffset,
        ];
    }

    private function buildMt5Health(?Portfolio $portfolio): array
    {
        $defaultHealth = [
            'status' => 'never_connected',
            'label' => 'Not Connected',
            'lastSyncAt' => null,
            'lastError' => null,
            'syncStatus' => null,
            'hasSyncedBefore' => false,
            'showBadge' => false,
        ];

        if (! $portfolio) {
            return $defaultHealth;
        }

        $lastSyncAt = $portfolio->last_sync_at;
        $lastSyncError = $portfolio->last_sync_error;
        $mt5SyncStatus = $portfolio->mt5_sync_status;

        $lastSyncIso = $lastSyncAt
            ? ($lastSyncAt instanceof Carbon
                ? $lastSyncAt->toISOString()
                : Carbon::parse($lastSyncAt)->toISOString())
            : null;

        $hasSyncedBefore = $lastSyncAt !== null;

        if (in_array($mt5SyncStatus, ['active', 'connected'], true)) {
            $status = 'online';
            $label = 'MT5 Online';
        } elseif ($mt5SyncStatus === 'syncing') {
            $status = 'syncing';
            $label = 'MT5 Syncing';
        } elseif ($lastSyncError) {
            $status = $hasSyncedBefore ? 'disconnected' : 'error';
            $label = $hasSyncedBefore ? 'Sync Disconnected' : 'Setup Error';
        } elseif ($hasSyncedBefore) {
            $status = 'disconnected';
            $label = 'Sync Disconnected';
        } else {
            $status = 'never_connected';
            $label = 'Not Connected';
        }

        return [
            'status' => $status,
            'label' => $label,
            'lastSyncAt' => $lastSyncIso,
            'lastError' => $lastSyncError,
            'syncStatus' => $mt5SyncStatus,
            'hasSyncedBefore' => $hasSyncedBefore,
            'showBadge' => true,
        ];
    }
}
