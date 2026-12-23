<?php

use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function queueBranch(): Branch
{
    return Branch::factory()->create(['name' => 'Cabang Antrean Cuti']);
}

function queueStaff(Branch $branch): User
{
    return User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
}

function queueLeave(User $user, string $status = 'menunggu', string $reason = 'Alasan antrean cuti'): LeaveRequest
{
    return LeaveRequest::create([
        'user_id' => $user->id,
        'type' => 'cuti',
        'start_date' => now()->addDays(3)->toDateString(),
        'end_date' => now()->addDays(4)->toDateString(),
        'days_count' => 2,
        'reason' => $reason,
        'status' => $status,
    ]);
}

test('manager operasional melihat antrean pengajuan cuti menunggu', function () {
    $branch = queueBranch();
    $staff = queueStaff($branch);
    queueLeave($staff, 'menunggu', 'Sakit gigi perlu ke dokter');
    queueLeave($staff, 'disetujui', 'Sudah diputuskan sebelumnya');

    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => null]);

    $this->actingAs($manager)
        ->get('/leaves/approvals')
        ->assertOk()
        ->assertSee('Sakit gigi perlu ke dokter')
        ->assertDontSee('Sudah diputuskan sebelumnya')
        ->assertSee('Setujui');
});

test('staf tidak boleh membuka antrean persetujuan cuti', function () {
    $branch = queueBranch();
    $staff = queueStaff($branch);

    $this->actingAs($staff)->get('/leaves/approvals')->assertForbidden();
});

test('admin boleh membuka antrean persetujuan cuti', function () {
    $branch = queueBranch();
    queueLeave(queueStaff($branch));

    $admin = User::factory()->create(['role' => 'admin', 'branch_id' => null]);

    $this->actingAs($admin)->get('/leaves/approvals')->assertOk()->assertSee('Setujui');
});
