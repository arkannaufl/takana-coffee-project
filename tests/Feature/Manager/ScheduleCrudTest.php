<?php

use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function scheduleFixtures(): array
{
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $shift = Shift::create([
        'name' => 'Pagi Jadwal',
        'start_time' => '07:00',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ]);
    $manager = User::factory()->create([
        'role' => 'manager',
        'division' => 'operasional',
        'branch_id' => $branchA->id,
    ]);
    $staffA = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branchA->id,
    ]);
    $staffB = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branchB->id,
    ]);

    return compact('branchA', 'branchB', 'shift', 'manager', 'staffA', 'staffB');
}

test('manager ops dapat menyusun jadwal staf cabangnya', function () {
    $data = scheduleFixtures();
    $date = now()->addDay()->toDateString();

    $this->actingAs($data['manager'])->post('/manager/schedules', [
        'user_id' => $data['staffA']->id,
        'shift_id' => $data['shift']->id,
        'branch_id' => $data['branchA']->id,
        'work_date' => $date,
    ])->assertRedirect('/manager/schedules')->assertSessionHasNoErrors();

    expect(ShiftSchedule::where('user_id', $data['staffA']->id)->whereDate('work_date', $date)->exists())->toBeTrue();
});

test('manager ops dapat menyusun jadwal staf cabang lain', function () {
    $data = scheduleFixtures();
    $tanggal = now()->addDay()->toDateString();

    $this->actingAs($data['manager'])->post('/manager/schedules', [
        'user_id' => $data['staffB']->id,
        'shift_id' => $data['shift']->id,
        'branch_id' => $data['branchB']->id,
        'work_date' => $tanggal,
    ])->assertRedirect('/manager/schedules')->assertSessionHasNoErrors();

    expect(ShiftSchedule::where('user_id', $data['staffB']->id)->whereDate('work_date', $tanggal)->exists())->toBeTrue();
});

test('jadwal staf ganda pada tanggal sama ditolak', function () {
    $data = scheduleFixtures();
    $date = now()->addDay()->toDateString();
    ShiftSchedule::create([
        'user_id' => $data['staffA']->id,
        'shift_id' => $data['shift']->id,
        'branch_id' => $data['branchA']->id,
        'work_date' => $date,
        'created_by' => $data['manager']->id,
    ]);

    $this->actingAs($data['manager'])->post('/manager/schedules', [
        'user_id' => $data['staffA']->id,
        'shift_id' => $data['shift']->id,
        'branch_id' => $data['branchA']->id,
        'work_date' => $date,
    ])->assertSessionHasErrors('user_id');
});

test('admin dapat menyusun jadwal manager tanpa cabang', function () {
    $data = scheduleFixtures();
    $admin = User::factory()->create(['role' => 'admin', 'branch_id' => null]);
    $managerTarget = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'branch_id' => null]);

    $this->actingAs($admin)->post('/manager/schedules', [
        'user_id' => $managerTarget->id,
        'shift_id' => $data['shift']->id,
        'branch_id' => null,
        'work_date' => now()->addDay()->toDateString(),
    ])->assertRedirect('/manager/schedules')->assertSessionHasNoErrors();

    expect(ShiftSchedule::where('user_id', $managerTarget->id)->sole()->branch_id)->toBeNull();
});

test('manager ops tidak dapat menyusun jadwal manager', function () {
    $data = scheduleFixtures();
    $managerTarget = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'branch_id' => null]);

    $this->actingAs($data['manager'])->post('/manager/schedules', [
        'user_id' => $managerTarget->id,
        'shift_id' => $data['shift']->id,
        'branch_id' => null,
        'work_date' => now()->addDay()->toDateString(),
    ])->assertForbidden();
});
