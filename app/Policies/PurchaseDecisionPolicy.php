<?php

namespace App\Policies;

use App\Models\PurchaseRequest;
use App\Models\User;

class PurchaseDecisionPolicy
{
    public function decide(User $user, PurchaseRequest $request): bool
    {
        $threshold = (float) setting('approval_threshold', 1000000);
        $total = (float) $request->total_requested;

        if ($total >= $threshold) {
            return $user->role === 'admin';
        }

        return $user->role === 'manager' && $user->division === 'purchasing';
    }
}
