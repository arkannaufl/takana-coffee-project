<?php

namespace App\Policies;

use App\Enums\Division;
use App\Models\ShiftSchedule;
use App\Models\User;

class SchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin' || $user->role === 'manager';
    }

    public function create(User $user): bool
    {
        // manager operasional dapat membuat schedule untuk staf di cabangnya
        return $user->role === 'manager' && $user->division === Division::Operasional->value;
    }

    public function update(User $user, ShiftSchedule $schedule): bool
    {
        // hanya manager operasional yang meng‑assign staff ke cabangnya
        return $this->create($user);
    }

    public function delete(User $user, ShiftSchedule $schedule): bool
    {
        // manager operasional dapat menghapus schedule stafnya
        return $this->create($user);
    }
}
