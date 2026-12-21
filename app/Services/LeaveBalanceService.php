<?php

namespace App\Services;

use App\Models\LeaveBalance;
use App\Models\User;

class LeaveBalanceService
{
    public function forUser(User $user, int $year): LeaveBalance
    {
        return LeaveBalance::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'year' => $year,
            ],
            [
                'quota_days' => (int) setting('cuti_quota_days', 12),
                'used_days' => 0,
            ],
        );
    }

    public function remainingDays(LeaveBalance $balance): int
    {
        return $balance->quota_days - $balance->used_days;
    }

    public function isBeyondBalance(LeaveBalance $balance, int $days): bool
    {
        return $balance->used_days + $days > $balance->quota_days;
    }
}
