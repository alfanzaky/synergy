<?php

namespace App\Policies;

use App\Models\Trade;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TradePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the trade.
     */
    public function view(User $user, Trade $trade): bool
    {
        return $user->id === $trade->user_id;
    }

    /**
     * Determine whether the user can create trades.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the trade.
     */
    public function update(User $user, Trade $trade): bool
    {
        return $user->id === $trade->user_id && $trade->isOpen();
    }

    /**
     * Determine whether the user can close the trade.
     */
    public function close(User $user, Trade $trade): bool
    {
        return $user->id === $trade->user_id && $trade->isOpen();
    }

    /**
     * Determine whether the user can delete the trade.
     */
    public function delete(User $user, Trade $trade): bool
    {
        return $user->id === $trade->user_id && $trade->isOpen();
    }
}
