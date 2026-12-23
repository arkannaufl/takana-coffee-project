<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogPolicy
{
    /**
     * Matriks §2.3 memberi halaman log ke admin, manager, dan staf.
     * Checklist `log_aktivitas` staf ditegakkan middleware `staff-menu:log_aktivitas`
     * (Ruling 1), bukan di sini — satu sumber kebenaran per aturan.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'manager', 'staf'], true);
    }

    /**
     * Cakupan baris: admin semua pengguna, role lain hanya barisnya sendiri.
     * Admin compro tidak diberi akses (Ruling 3).
     */
    public function view(User $user, ActivityLog $log): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if (! in_array($user->role, ['manager', 'staf'], true)) {
            return false;
        }

        return $log->user_id === $user->id;
    }

    /**
     * Ruling 2: log adalah jejak audit, export hanya untuk admin.
     */
    public function export(User $user): bool
    {
        return $user->role === 'admin';
    }
}
