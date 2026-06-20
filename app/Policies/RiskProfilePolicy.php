<?php

namespace App\Policies;

use App\Models\RiskProfile;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class RiskProfilePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any risk profiles.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the risk profile.
     */
    public function view(User $user, RiskProfile $riskProfile): bool
    {
        return $user->id === $riskProfile->user_id;
    }

    /**
     * Determine whether the user can create risk profiles.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the risk profile.
     */
    public function update(User $user, RiskProfile $riskProfile): bool
    {
        return $user->id === $riskProfile->user_id;
    }

    /**
     * Determine whether the user can delete the risk profile.
     */
    public function delete(User $user, RiskProfile $riskProfile): bool
    {
        return $user->id === $riskProfile->user_id;
    }
}
