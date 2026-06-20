<?php

namespace App\Providers;

use App\Contracts\ForexProviderInterface;
use App\Events\TradeUpdated;
use App\Listeners\InvalidateTradeAnalyticsCache;
use App\Models\JournalEntry;
use App\Models\Portfolio;
use App\Models\TradePlan;
use App\Models\User;
use App\Models\Watchlist;
use App\Observers\UserObserver;
use App\Policies\JournalEntryPolicy;
use App\Policies\PortfolioPolicy;
use App\Policies\TradePlanPolicy;
use App\Policies\WatchlistPolicy;
use App\Services\ForexProvider\ExchangerateHostProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            ForexProviderInterface::class,
            ExchangerateHostProvider::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Gate::policy(JournalEntry::class, JournalEntryPolicy::class);
        Gate::policy(Portfolio::class, PortfolioPolicy::class);
        Gate::policy(TradePlan::class, TradePlanPolicy::class);
        Gate::policy(Watchlist::class, WatchlistPolicy::class);

        User::observe(UserObserver::class);

        // Invalidate analytics caches whenever a trade is created, updated, or deleted.
        // Runs asynchronously on the 'balance' queue after the transaction commits.
        Event::listen(TradeUpdated::class, InvalidateTradeAnalyticsCache::class);

        $this->configureMt5WebhookRateLimits();
    }

    /**
     * Register rate limiters for MT5 webhook endpoints.
     *
     * Keying is based on webhook token (not IP) because MT5 EAs often run
     * behind NAT/proxy where many accounts share the same IP address.
     * Fallback to IP when token is absent to still throttle unauthenticated probes.
     */
    private function configureMt5WebhookRateLimits(): void
    {
        // Live sync endpoint: allow up to 120 requests/minute (2 req/sec per EA).
        // This covers normal EA heartbeat intervals (1–5 seconds).
        RateLimiter::for('mt5-webhook', function (Request $request) {
            $key = $request->header('X-Webhook-Token')
                ?? $request->input('webhook_token')
                ?? $request->ip();

            return Limit::perMinute(120)->by($key);
        });

        // History import endpoint: much lower — batch jobs are sent once,
        // not in a continuous loop. 20/minute allows for re-sends on failure.
        RateLimiter::for('mt5-import', function (Request $request) {
            $key = $request->header('X-Webhook-Token')
                ?? $request->input('webhook_token')
                ?? $request->ip();

            return Limit::perMinute(20)->by($key);
        });

        // Reveal token endpoint: very tight to prevent brute forcing
        RateLimiter::for('reveal-token', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });
    }
}
