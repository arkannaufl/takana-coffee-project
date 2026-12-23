<?php

namespace App\Policies;

use App\Models\SopDocument;
use App\Models\User;

class SopDocumentPolicy
{
    /**
     * Matriks §2.3: SOP & resep dilihat admin, manager operasional, dan seluruh staf
     * (leader maupun non-leader) — tanpa tanda `*`, jadi tidak bergantung checklist menu.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user) || $user->role === 'staf';
    }

    /**
     * Dokumen nonaktif tetap boleh dibuka: FR-13.3 "bukan hilang dari riwayat".
     */
    public function view(User $user, SopDocument $document): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Kelola hanya manager operasional (Ruling 1: admin & staf hanya melihat).
     */
    public function create(User $user): bool
    {
        return $this->isOpsManager($user);
    }

    public function update(User $user, SopDocument $document): bool
    {
        return $this->isOpsManager($user);
    }

    public function delete(User $user, SopDocument $document): bool
    {
        return $this->isOpsManager($user);
    }

    /**
     * Ruling 2: matriks menulis "lihat" (bukan "lihat + export") untuk staf.
     */
    public function export(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    private function isOpsManager(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'operasional';
    }
}
