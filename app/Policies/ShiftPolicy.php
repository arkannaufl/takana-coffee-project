<?php

namespace App\Policies;

use App\Enums\Division;
use App\Models\Shift;
use App\Models\User;

class ShiftPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    public function view(User $user, Shift $shift): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->isOpsManager($user);
    }

    public function update(User $user, Shift $shift): bool
    {
        return $this->isOpsManager($user);
    }

    public function delete(User $user, Shift $shift): bool
    {
        return $this->isOpsManager($user);
    }

    private function isOpsManager(User $user): bool
    {
        return $user->role === 'manager' && $user->division === Division::Operasional->value;
    }
}
