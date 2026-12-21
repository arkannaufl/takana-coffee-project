<?php

namespace App\Policies;

use App\Models\LeaveBalance;
use App\Models\User;

class LeaveBalancePolicy
{
    public function view(User $user, ?LeaveBalance $balance = null): bool
    {
        if ($user->role === 'admin' || $balance === null) {
            return true;
        }

        return $balance->user_id === $user->id
            || ($user->role === 'manager'
                && $user->division === 'operasional'
                && $balance->user?->role === 'staf');
    }

    public function update(User $user): bool
    {
        return $user->role === 'admin' && $user->is_active;
    }
}
