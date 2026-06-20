<?php

namespace App\Policies;

use App\Models\TradePlan;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TradePlanPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any trade plans.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the trade plan.
     */
    public function view(User $user, TradePlan $tradePlan): bool
    {
        return $user->id === $tradePlan->user_id;
    }

    /**
     * Determine whether the user can create trade plans.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the trade plan.
     * Executed plans are immutable.
     */
    public function update(User $user, TradePlan $tradePlan): bool
    {
        return $user->id === $tradePlan->user_id && $tradePlan->isMutable();
    }

    /**
     * Determine whether the user can delete the trade plan.
     * Executed plans cannot be deleted.
     */
    public function delete(User $user, TradePlan $tradePlan): bool
    {
        return $user->id === $tradePlan->user_id && $tradePlan->isMutable();
    }

    /**
     * Determine whether the user can execute the trade plan.
     * Only draft or planned plans can be executed.
     */
    public function execute(User $user, TradePlan $tradePlan): bool
    {
        return $user->id === $tradePlan->user_id && $tradePlan->isExecutable();
    }

    /**
     * Determine whether the user can cancel the trade plan.
     * Only draft or planned plans can be cancelled.
     */
    public function cancel(User $user, TradePlan $tradePlan): bool
    {
        return $user->id === $tradePlan->user_id && $tradePlan->isCancellable();
    }
}
