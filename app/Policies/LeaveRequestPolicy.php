<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'manager', 'staf'], true);
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->role === 'admin'
            || $this->isOpsManager($user)
            || $leaveRequest->user_id === $user->id;
    }

    /** Cuti hanya untuk staf; manager mengajukan cuti di luar sistem. */
    public function create(User $user): bool
    {
        return $user->role === 'staf' && $user->is_active;
    }

    public function decideAny(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    public function decide(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    public function cancel(User $user, LeaveRequest $leaveRequest): bool
    {
        return $leaveRequest->user_id === $user->id
            && $leaveRequest->status->value === 'menunggu';
    }

    private function isOpsManager(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'operasional';
    }
}
