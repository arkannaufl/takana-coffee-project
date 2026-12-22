<?php

namespace App\Policies;

use App\Models\ExpenseCategory;
use App\Models\User;

class ExpenseCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'manager' && $user->division === 'keuangan');
    }

    public function view(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    public function update(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $this->manages($user);
    }

    private function manages(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'keuangan';
    }
}
