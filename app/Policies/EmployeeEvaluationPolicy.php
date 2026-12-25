<?php

namespace App\Policies;

use App\Enums\StaffMenu;
use App\Models\EmployeeEvaluation;
use App\Models\User;

class EmployeeEvaluationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user) || $this->canEvaluate($user);
    }

    /**
     * Boleh membuka form penilaian sama sekali? Dipakai tombol modal di daftar,
     * sebelum subjek penilaian dipilih.
     */
    public function createAny(User $user): bool
    {
        return $this->canEvaluate($user);
    }

    public function create(User $user, User $subject): bool
    {
        return $this->canEvaluate($user)
            && $subject->role === 'staf'
            && $subject->is_active
            && $subject->branch_id !== null
            && $subject->branch_id === $user->branch_id
            && $subject->id !== $user->id;
    }

    public function view(User $user, EmployeeEvaluation $evaluation): bool
    {
        if ($user->role === 'admin' || $this->isOpsManager($user)) {
            return true;
        }

        // Penilai hanya melihat hasilnya selama ia masih berhak mengisi penilaian.
        // Rute `show` berada di luar grup `staff-menu`, jadi penjagaan menu wajib di sini.
        // Yang dinilai tidak pernah boleh melihat skornya, termasuk bila ia leader.
        return $evaluation->evaluator_id === $user->id && $this->canEvaluate($user);
    }

    public function update(User $user, EmployeeEvaluation $evaluation): bool
    {
        return $evaluation->evaluator_id === $user->id && $this->canEvaluate($user);
    }

    public function report(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    /**
     * Syarat mengisi penilaian: staf yang ditandai leader dan memegang menu.
     */
    private function canEvaluate(User $user): bool
    {
        return $user->role === 'staf'
            && $user->is_leader
            && $user->hasStaffMenu(StaffMenu::PenilaianKaryawan);
    }

    private function isOpsManager(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'operasional';
    }
}
