<?php

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function correctionFixtures(): array
{
    $branch = Branch::factory()->create();
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);
    $shift = Shift::create([
        'name' => 'Correction '.fake()->unique()->numerify('####'),
        'start_time' => '07:00',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ]);
    $schedule = ShiftSchedule::create([
        'user_id' => $staff->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => today(),
        'created_by' => $ops->id,
    ]);
    $attendance = Attendance::create([
        'user_id' => $staff->id,
        'branch_id' => $branch->id,
        'shift_schedule_id' => $schedule->id,
        'work_date' => today(),
        'status' => 'alpha',
        'is_auto_checkout' => false,
        'check_out_reason' => 'alpha by system',
    ]);

    return compact('branch', 'ops', 'finance', 'staff', 'shift', 'schedule', 'attendance');
}

test('admin dapat mengoreksi presensi dengan alasan dan tercatat', function () {
    $data = correctionFixtures();
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->put("/attendance/{$data['attendance']->id}/correct", [
        'status' => 'hadir',
        'check_out_reason' => 'Koreksi admin berdasarkan bukti.',
    ])->assertRedirect('/attendance/report')->assertSessionHasNoErrors();

    expect($data['attendance']->fresh()->status)->toBe('hadir');
    expect(ActivityLog::where('subject_type', Attendance::class)->where('subject_id', $data['attendance']->id)->where('action', 'update')->exists())->toBeTrue();
});

test('manager ops dapat mengoreksi presensi', function () {
    $data = correctionFixtures();

    $this->actingAs($data['ops'])->put("/attendance/{$data['attendance']->id}/correct", [
        'status' => 'izin',
        'check_out_reason' => 'Koreksi ops berdasarkan laporan.',
    ])->assertRedirect('/attendance/report')->assertSessionHasNoErrors();

    expect($data['attendance']->fresh()->status)->toBe('izin');
});

test('manager non ops tidak dapat mengoreksi presensi', function () {
    $data = correctionFixtures();

    $this->actingAs($data['finance'])->put("/attendance/{$data['attendance']->id}/correct", [
        'status' => 'hadir',
        'check_out_reason' => 'Koreksi tidak berwenang.',
    ])->assertForbidden();
});

test('koreksi tanpa alasan ditolak', function () {
    $data = correctionFixtures();
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->put("/attendance/{$data['attendance']->id}/correct", [
        'status' => 'hadir',
    ])->assertSessionHasErrors('check_out_reason');
});
