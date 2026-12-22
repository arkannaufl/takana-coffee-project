<?php

namespace App\Policies;

use App\Enums\StaffMenu;
use App\Models\EmployeeEvaluation;
use App\Models\User;

class EmployeeEvaluationPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->role === 'admin' || $this->isOpsManager($user)) {
            return true;
        }

        return $user->role === 'staf'
            && $user->is_leader
            && $user->hasStaffMenu(StaffMenu::PenilaianKaryawan);
    }

    public function create(User $user, User $subject): bool
    {
        return $user->role === 'staf'
            && $user->is_leader
            && $user->hasStaffMenu(StaffMenu::PenilaianKaryawan)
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

        // Yang dinilai tidak pernah boleh melihat skornya, termasuk bila ia leader.
        return $evaluation->evaluator_id === $user->id;
    }

    public function update(User $user, EmployeeEvaluation $evaluation): bool
    {
        return $evaluation->evaluator_id === $user->id;
    }

    public function report(User $user): bool
    {
        return $user->role === 'admin' || $this->isOpsManager($user);
    }

    private function isOpsManager(User $user): bool
    {
        return $user->role === 'manager' && $user->division === 'operasional';
    }
}
