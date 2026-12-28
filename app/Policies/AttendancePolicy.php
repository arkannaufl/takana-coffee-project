<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    /** Presensi hanya untuk staf; manager bekerja lintas cabang tanpa presensi. */
    public function checkIn(User $user): bool
    {
        return $user->role === 'staf' && $user->is_active;
    }

    public function checkOut(User $user, Attendance $attendance): bool
    {
        return $this->checkIn($user) && $attendance->user_id === $user->id;
    }

    public function correct(User $user, Attendance $attendance): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    public function report(User $user): bool
    {
        return $this->viewAny($user);
    }

    private function isOpsManager(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'operasional';
    }
}
