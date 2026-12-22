<?php

namespace App\Policies;

use App\Enums\StaffMenu;
use App\Models\StockUsage;
use App\Models\User;

class StockUsagePolicy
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

    public function view(User $user, StockUsage $usage): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'manager' && $user->division === 'purchasing') {
            return true;
        }

        return $user->role === 'staf'
            && $usage->branch_id === $user->branch_id
            && $user->hasStaffMenu(StaffMenu::PemakaianStok);
    }

    public function create(User $user): bool
    {
        if ($user->role === 'manager' && $user->division === 'purchasing') {
            return true;
        }

        return $user->role === 'staf'
            && $user->branch_id !== null
            && $user->hasStaffMenu(StaffMenu::PemakaianStok);
    }
}
