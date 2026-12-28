<?php

namespace App\Services;

use App\Models\Attendance;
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

    public function applyUsage(User $user, int $year, int $days, string $source): void
    {
        if ($days <= 0) {
            return;
        }

        $balance = $this->lockForUser($user, $year);
        $balance->update(['used_days' => $balance->used_days + $days]);
    }

    public function reverseUsage(User $user, int $year, int $days, string $source): void
    {
        if ($days <= 0) {
            return;
        }

        $balance = $this->lockForUser($user, $year);
        $balance->update(['used_days' => max(0, $balance->used_days - $days)]);
    }

    /**
     * Menyelaraskan pemakaian kuota sebuah presensi ke jumlah hari target.
     * Idempotent karena delta dihitung dari marker `quota_days_used` yang tersimpan
     * pada baris presensi, bukan dari pemanggilan berulang.
     */
    public function syncAttendanceUsage(Attendance $attendance, int $targetDays): void
    {
        $target = max(0, $targetDays);
        $current = (int) $attendance->quota_days_used;
        $delta = $target - $current;

        if ($delta !== 0) {
            $year = (int) $attendance->work_date->year;
            $source = 'attendance:'.$attendance->id;

            if ($delta > 0) {
                $this->applyUsage($attendance->user, $year, $delta, $source);
            } else {
                $this->reverseUsage($attendance->user, $year, -$delta, $source);
            }
        }

        if ($current !== $target) {
            $attendance->update(['quota_days_used' => $target]);
        }
    }

    private function lockForUser(User $user, int $year): LeaveBalance
    {
        $balance = $this->forUser($user, $year);

        return LeaveBalance::query()->whereKey($balance->id)->lockForUpdate()->firstOrFail();
    }
}
