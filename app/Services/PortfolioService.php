<?php

namespace App\Services;

use App\Helpers\CacheHelper;
use App\Models\Portfolio;
use App\Models\User;
use App\Services\MetaTrader\BrokerTimeResolver;
use Illuminate\Support\Facades\Log;

class PortfolioService
{
    /**
     * Cache duration in seconds (10 seconds for snappy UI).
     */
    protected const CACHE_DURATION = 10;

    /**
     * Cache tag prefix for user-specific portfolio cache.
     */
    protected const CACHE_TAG_PREFIX = 'user_portfolio';

    /**
     * Create a default portfolio for a user.
     */
    public function createDefaultPortfolio(User $user): Portfolio
    {
        try {
            $portfolio = Portfolio::create([
                'user_id' => $user->id,
                'name' => 'Default Portfolio',
                'is_default' => true,
                'balance' => 0,
                'currency' => 'USD',
                'broker_timezone' => 0,
                'broker_timezone_mode' => BrokerTimeResolver::MODE_FIXED_OFFSET,
                'broker_timezone_offset' => 0,
                'broker_timezone_label' => 'Fixed UTC',
                'webhook_token' => bin2hex(random_bytes(16)),
            ]);

            Log::info('Default portfolio created', [
                'portfolio_id' => $portfolio->id,
                'user_id' => $user->id,
            ]);

            return $portfolio;
        } catch (\Exception $e) {
            Log::error('Failed to create default portfolio', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);
            throw new \RuntimeException('Failed to create default portfolio. Please try again.');
        }
    }

    /**
     * Create a new portfolio for a user based on input data.
     */
    public function createPortfolio(User $user, array $data): Portfolio
    {
        try {
            // A portfolio might be set to default if it's the user's only portfolio
            $hasPortfolios = $user->portfolios()->exists();
            $timeProfile = $this->normalizeBrokerTimeProfile($data);

            $portfolio = Portfolio::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'is_default' => ! $hasPortfolios,
                'balance' => $data['initial_balance'],
                'currency' => $data['currency'],
                'broker_timezone' => $timeProfile['offset'],
                'broker_timezone_mode' => $timeProfile['mode'],
                'broker_timezone_offset' => $timeProfile['offset'],
                'broker_timezone_label' => $timeProfile['label'],
                'webhook_token' => bin2hex(random_bytes(16)),
            ]);

            Log::info('New portfolio created via Add Portfolio UI', [
                'portfolio_id' => $portfolio->id,
                'user_id' => $user->id,
            ]);

            return $portfolio;
        } catch (\Exception $e) {
            Log::error('Failed to create portfolio', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);
            throw new \RuntimeException('Failed to create portfolio. Please try again.');
        }
    }

    /**
     * Recalculate portfolio balance based on closed trades.
     *
     * @deprecated Logika kalkulasi sudah dipindahkan ke BalanceMutationService::heal().
     *   Method ini dipertahankan sebagai thin wrapper untuk backward compatibility.
     *   Panggilan langsung ke BalanceMutationService::heal() lebih direkomendasikan.
     */
    public function recalculateBalance(int $portfolioId): void
    {
        app(BalanceMutationService::class)->heal($portfolioId);
    }

    /**
     * Get dashboard summary for a user.
     */
    public function getDashboardSummary(int $userId, ?int $portfolioId = null): array
    {
        $cacheKey = "dashboard_summary:{$userId}:".($portfolioId ?? 'default');
        $cacheTag = self::CACHE_TAG_PREFIX.':'.$userId;

        return CacheHelper::remember($cacheKey, self::CACHE_DURATION, function () use ($userId, $portfolioId) {
            try {
                $query = Portfolio::where('user_id', $userId);

                if ($portfolioId) {
                    $portfolio = $query->find($portfolioId);
                } else {
                    $portfolio = $query->where('is_default', true)->first();
                }

                if (! $portfolio) {
                    return [
                        'balance' => 0,
                        'total_pnl' => 0,
                        'withdrawals' => 0,
                        'currency' => 'USD',
                        'portfolio_id' => null,
                    ];
                }

                // Optimize: Single aggregate query instead of two separate queries
                $stats = $portfolio->trades()
                    ->selectRaw("
                        COALESCE(SUM(CASE WHEN status = 'closed' THEN profit_loss ELSE 0 END), 0) as total_pnl,
                        COALESCE(SUM(CASE WHEN status = 'open' THEN profit_loss ELSE 0 END), 0) as floating_pnl,
                        COALESCE(SUM(CASE WHEN status = 'closed' AND profit_loss < 0 THEN profit_loss ELSE 0 END), 0) as total_loss
                    ")
                    ->first();

                $totalPnL = (float) $stats->total_pnl;
                $floatingPnL = (float) $stats->floating_pnl;
                $withdrawals = abs((float) $stats->total_loss);

                return [
                    'balance'          => (float) $portfolio->balance,
                    'equity'           => (float) $portfolio->equity,
                    'total_pnl'        => (float) $totalPnL,
                    'floating_pnl'     => (float) $floatingPnL,
                    'withdrawals'      => (float) $withdrawals,
                    'currency'         => $portfolio->currency,
                    'portfolio_id'     => $portfolio->id,
                    'connection_type'  => $portfolio->connection_type,
                    'connection_status' => $portfolio->connection_status,
                    // MT5 Health badge fields — were missing, causing the badge to always show OFFLINE
                    'last_sync_at'     => $portfolio->last_sync_at,
                    'last_sync_error'  => $portfolio->last_sync_error,
                    'is_connected'     => in_array($portfolio->connection_status, ['connected', 'active'], true)
                                         && $portfolio->last_sync_error === null,
                ];
            } catch (\Exception $e) {
                Log::error('Failed to get dashboard summary', [
                    'error' => $e->getMessage(),
                    'user_id' => $userId,
                ]);
                throw new \RuntimeException('Failed to load dashboard summary. Please try again.');
            }
        }, [$cacheTag]);
    }

    /**
     * Get user's default portfolio.
     */
    public function getDefaultPortfolio(int $userId): ?Portfolio
    {
        return Portfolio::where('user_id', $userId)
            ->where('is_default', true)
            ->first();
    }

    /**
     * Check if user can create additional portfolios (Pro feature).
     */
    public function canCreateAdditionalPortfolio(User $user): bool
    {
        // Free tier: only 1 portfolio (default)
        // Pro tier: unlimited
        if ($user->isPro()) {
            return true;
        }

        $portfolioCount = Portfolio::where('user_id', $user->id)->count();

        return $portfolioCount < 3;
    }

    /**
     * Normalize old numeric timezone input and the new profile fields into one shape.
     *
     * @return array{mode: string, offset: int, label: string}
     */
    private function normalizeBrokerTimeProfile(array $data): array
    {
        $mode = (string) ($data['broker_timezone_mode'] ?? BrokerTimeResolver::MODE_FIXED_OFFSET);

        if (! in_array($mode, [BrokerTimeResolver::MODE_FIXED_OFFSET, BrokerTimeResolver::MODE_NEW_YORK_CLOSE], true)) {
            $mode = BrokerTimeResolver::MODE_FIXED_OFFSET;
        }

        $offset = $data['broker_timezone_offset'] ?? $data['broker_timezone'] ?? 0;
        $offset = max(-12, min(14, (int) $offset));

        if ($mode === BrokerTimeResolver::MODE_NEW_YORK_CLOSE) {
            return [
                'mode' => $mode,
                'offset' => 2,
                'label' => 'New York Close (UTC+2/+3 DST)',
            ];
        }

        return [
            'mode' => BrokerTimeResolver::MODE_FIXED_OFFSET,
            'offset' => $offset,
            'label' => $offset === 0 ? 'Fixed UTC' : sprintf('Fixed UTC%+d', $offset),
        ];
    }
}
