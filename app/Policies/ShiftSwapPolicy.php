<?php

namespace App\Policies;

use App\Models\ShiftSwapRequest;
use App\Models\User;

class ShiftSwapPolicy
{
    public function create(User $user, ShiftSwapRequest $request): bool
    {
        return $request->requesterSchedule?->user_id === $user->id;
    }

    public function decide(User $user, ?ShiftSwapRequest $request = null): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'manager' && $user->division === 'operasional');
    }
}
