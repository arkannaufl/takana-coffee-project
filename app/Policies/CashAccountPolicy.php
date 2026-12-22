<?php

namespace App\Policies;

use App\Models\CashAccount;
use App\Models\User;

class CashAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'manager' && $user->division === 'keuangan');
    }

    public function view(User $user, CashAccount $cashAccount): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, CashAccount $cashAccount): bool
    {
        return $user->role === 'admin';
    }
}
