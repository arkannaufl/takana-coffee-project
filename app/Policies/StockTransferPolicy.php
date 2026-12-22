<?php

namespace App\Policies;

use App\Models\StockTransfer;
use App\Models\User;

class StockTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'manager' && $user->division === 'purchasing');
    }

    public function view(User $user, StockTransfer $transfer): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function decide(User $user, StockTransfer $transfer): bool
    {
        $threshold = (float) setting('approval_threshold', 1000000);

        if ((float) $transfer->total_value >= $threshold) {
            return $user->role === 'admin';
        }

        return $user->role === 'manager' && $user->division === 'purchasing';
    }

    public function receive(User $user, StockTransfer $transfer): bool
    {
        return $user->role === 'manager' && $user->division === 'purchasing';
    }

    public function report(User $user): bool
    {
        return $this->viewAny($user);
    }
}
