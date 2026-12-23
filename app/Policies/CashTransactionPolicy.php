<?php

namespace App\Policies;

use App\Models\User;

class CashTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->sees($user);
    }

    public function view(User $user): bool
    {
        return $this->sees($user);
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    public function update(User $user): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user): bool
    {
        return $this->manages($user);
    }

    public function confirm(User $user): bool
    {
        return $this->manages($user);
    }

    public function report(User $user): bool
    {
        return $this->sees($user);
    }

    public function profitLoss(User $user): bool
    {
        // PRD §6.11 butir uji: manager keuangan membuka laba rugi -> 403.
        // PRD §2.1 menyebut "lihat" — konflik teks PRD, dicatat di laporan audit.
        return $user->role === 'admin';
    }

    /**
     * Audit 12 bulan: admin penuh, manager keuangan view only (PRD §2.3).
     */
    public function audit(User $user): bool
    {
        return $this->sees($user);
    }

    /**
     * Export audit hanya admin (PRD FR-11.7 "admin penuh ... export xlsx").
     */
    public function auditExport(User $user): bool
    {
        return $user->role === 'admin';
    }

    private function sees(User $user): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'manager' && $user->division === 'keuangan');
    }

    private function manages(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'keuangan';
    }
}
