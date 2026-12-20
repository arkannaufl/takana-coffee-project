<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    private function isOpsManager(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'operasional';
    }

    public function viewAny(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    public function view(User $user, User $model): bool
    {
        return $user->role === 'admin' || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    public function createManager(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function createStaff(User $user): bool
    {
        return $this->isOpsManager($user);
    }

    public function update(User $user, User $model): bool
    {
        if ($user->role === 'admin') {
            return in_array($model->role, ['manager', 'admin_compro'], true) || $user->id === $model->id;
        }

        if ($this->isOpsManager($user)) {
            return $model->role === 'staf';
        }

        return false;
    }

    public function delete(User $user, User $model): bool
    {
        return $user->role === 'admin'
            && $user->id !== $model->id
            && $model->role !== 'admin';
    }
}