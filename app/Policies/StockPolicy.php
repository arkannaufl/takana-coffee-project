<?php

namespace App\Policies;

use App\Enums\StaffMenu;
use App\Models\User;

class StockPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'manager' && $user->division === 'purchasing') {
            return true;
        }

        return $user->role === 'staf' && $user->hasStaffMenu(StaffMenu::PemakaianStok);
    }

    public function adjust(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'purchasing';
    }

    public function report(User $user): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'manager' && $user->division === 'purchasing');
    }
}
