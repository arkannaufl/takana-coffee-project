<?php

namespace App\Models;

use App\Enums\Division;
use App\Enums\StaffMenu;
use App\Models\Concerns\LogsActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'phone', 'avatar_path', 'role', 'branch_id', 'employee_id', 'division', 'is_leader', 'staff_menus', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_leader' => 'boolean',
            'staff_menus' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function shiftSchedules(): HasMany
    {
        return $this->hasMany(ShiftSchedule::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function evaluationsGiven(): HasMany
    {
        return $this->hasMany(EmployeeEvaluation::class, 'evaluator_id');
    }

    public function evaluationsReceived(): HasMany
    {
        return $this->hasMany(EmployeeEvaluation::class, 'subject_id');
    }

    public function hasStaffMenu(StaffMenu $menu): bool
    {
        return in_array($menu->value, $this->staff_menus ?? [], true);
    }

    public function isManagerOf(Division $division): bool
    {
        return $this->role === 'manager' && $this->division === $division->value;
    }

    public function isBranchStaff(): bool
    {
        return $this->role === 'staf' && $this->branch_id !== null;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Administrator',
            'admin_compro' => 'Admin Compro',
            'manager' => 'Manager',
            'staf' => 'Staf',
            default => ucfirst((string) $this->role),
        };
    }
}
