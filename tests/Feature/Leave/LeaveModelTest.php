<?php

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\Attachment;
use App\Models\Branch;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

function leaveUser(array $attributes = []): User
{
    $branch = Branch::factory()->create();

    return User::factory()->create(array_merge([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_active' => true,
    ], $attributes));
}

test('leave request menyimpan enum, tanggal, dan relasi attachment', function () {
    $user = leaveUser();
    $leave = LeaveRequest::create([
        'user_id' => $user->id,
        'type' => LeaveType::Cuti,
        'start_date' => '2026-12-22',
        'end_date' => '2026-12-23',
        'days_count' => 2,
        'reason' => 'Keperluan keluarga penting',
        'status' => LeaveStatus::Menunggu,
        'is_beyond_balance' => false,
    ]);

    $attachment = Attachment::create([
        'attachable_type' => $leave->getMorphClass(),
        'attachable_id' => $leave->id,
        'path' => 'attachments/2026/12/doctor-letter.jpg',
        'kind' => 'surat_dokter',
        'uploaded_by' => $user->id,
    ]);

    expect($leave->type)->toBe(LeaveType::Cuti)
        ->and($leave->status)->toBe(LeaveStatus::Menunggu)
        ->and($leave->start_date->toDateString())->toBe('2026-12-22')
        ->and($leave->end_date->toDateString())->toBe('2026-12-23')
        ->and($leave->is_beyond_balance)->toBeFalse()
        ->and($leave->attachment->id)->toBe($attachment->id)
        ->and($leave->user->id)->toBe($user->id);
});

test('leave balance menolak duplikasi user dan tahun', function () {
    $user = leaveUser();
    $attributes = [
        'user_id' => $user->id,
        'year' => 2026,
        'quota_days' => 12,
        'used_days' => 0,
    ];

    LeaveBalance::create($attributes);

    expect(fn () => LeaveBalance::create($attributes))->toThrow(QueryException::class);
});

test('leave balance menghitung sisa hari', function () {
    $user = leaveUser();
    $balance = LeaveBalance::create([
        'user_id' => $user->id,
        'year' => 2026,
        'quota_days' => 12,
        'used_days' => 4,
    ]);

    expect($balance->remainingDays())->toBe(8)
        ->and($balance->user->id)->toBe($user->id);
});

test('leave policy mengizinkan pengaju dan approver sesuai role', function () {
    $staff = leaveUser();
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $leave = LeaveRequest::create([
        'user_id' => $staff->id,
        'type' => LeaveType::Cuti,
        'start_date' => '2026-12-22',
        'end_date' => '2026-12-22',
        'days_count' => 1,
        'reason' => 'Keperluan keluarga penting',
        'status' => LeaveStatus::Menunggu,
        'is_beyond_balance' => false,
    ]);

    expect(Gate::forUser($staff)->allows('leave.create'))->toBeTrue()
        ->and(Gate::forUser($staff)->allows('leave.view', $leave))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('leave.decide', $leave))->toBeTrue()
        ->and(Gate::forUser($ops)->allows('leave.decide', $leave))->toBeTrue()
        ->and(Gate::forUser($finance)->allows('leave.decide', $leave))->toBeFalse();
});
