<?php

namespace App\Observers;

use App\Models\User;
use App\Models\Watchlist;
use App\Services\PortfolioService;
use Illuminate\Support\Facades\Log;

class UserObserver
{
    public function __construct(
        private PortfolioService $portfolioService
    ) {}

    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        try {
            // Create default portfolio ONLY if user doesn't have one yet
            if (! $user->portfolios()->exists()) {
                $this->portfolioService->createDefaultPortfolio($user);

                Log::info('Default portfolio auto-created for user', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to auto-create default portfolio for user', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);
        }

        try {
            // Create default watchlist for new user
            Watchlist::create([
                'user_id' => $user->id,
                'name' => 'My Watchlist',
            ]);

            Log::info('Default watchlist auto-created for user', [
                'user_id' => $user->id,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to auto-create default watchlist for user', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);
        }
    }
}
