<?php

namespace App\Services\Risk;

use App\Models\Portfolio;
use App\Models\RiskProfile;
use App\Models\User;

class RiskProfileResolver
{
    /**
     * Resolve the active risk profile for a given user and portfolio.
     * If no active profile exists, creates and returns a default one.
     */
    public function resolveActiveProfile(User $user, Portfolio $portfolio): RiskProfile
    {
        $profile = RiskProfile::where('user_id', $user->id)
            ->where('portfolio_id', $portfolio->id)
            ->where('is_active', true)
            ->latest()
            ->first();

        if (! $profile) {
            $profile = RiskProfile::create([
                'user_id' => $user->id,
                'portfolio_id' => $portfolio->id,
                'name' => 'Default Profile',
                'risk_per_trade_percent' => 1.00,
                'max_daily_loss_percent' => 3.00,
                'max_weekly_loss_percent' => 6.00,
                'max_open_risk_percent' => 5.00,
                'max_trades_per_day' => 3,
                'min_risk_reward_ratio' => 2.00,
                'require_stop_loss' => true,
                'cooldown_after_losses' => 2,
                'is_active' => true,
            ]);
        }

        return $profile;
    }
}
