<?php

namespace App\Policies;

use App\Models\User;

class CashTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'manager' && $user->division === 'keuangan');
    }
}
