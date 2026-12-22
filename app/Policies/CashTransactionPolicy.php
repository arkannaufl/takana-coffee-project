<?php

namespace App\Policies;

use App\Models\User;

class CashTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->sees($user);
    }

    public function view(User $user): bool
    {
        return $this->sees($user);
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    public function update(User $user): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user): bool
    {
        return $this->manages($user);
    }

    public function confirm(User $user): bool
    {
        return $this->manages($user);
    }

    public function report(User $user): bool
    {
        return $this->sees($user);
    }

    public function profitLoss(User $user): bool
    {
        return $user->role === 'admin';
    }

    private function sees(User $user): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'manager' && $user->division === 'keuangan');
    }

    private function manages(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'keuangan';
    }
}
