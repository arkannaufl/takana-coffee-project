<?php

namespace App\Policies;

use App\Models\ShiftSchedule;
use App\Models\User;

class SchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    public function update(User $user, ShiftSchedule $schedule): bool
    {
        return $this->canManageSchedule($user, $schedule);
    }

    public function delete(User $user, ShiftSchedule $schedule): bool
    {
        return $this->canManageSchedule($user, $schedule);
    }

    private function canManageSchedule(User $user, ShiftSchedule $schedule): bool
    {
        if ($user->role === 'admin') {
            return $schedule->user?->role === 'manager';
        }

        return $this->isOpsManager($user)
            && $schedule->user?->role === 'staf'
            && (int) $schedule->branch_id === (int) $user->branch_id;
    }

    private function isOpsManager(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'operasional';
    }
}
