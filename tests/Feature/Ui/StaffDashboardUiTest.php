<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\LeaveBalance;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function staffDashFixtures(): array
{
    $branch = Branch::factory()->create(['name' => 'Cabang Staf', 'is_active' => true]);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $branch->id]);
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);

    $shift = Shift::create(['name' => 'Pagi Staf', 'start_time' => '08:00:00', 'end_time' => '16:00:00']);
    ShiftSchedule::create([
        'user_id' => $staff->id,
        'branch_id' => $branch->id,
        'shift_id' => $shift->id,
        'created_by' => $manager->id,
        'work_date' => today(),
    ]);

    Attendance::create([
        'user_id' => $staff->id,
        'branch_id' => $branch->id,
        'work_date' => today(),
        'status' => 'hadir',
        'check_in_at' => now()->setTime(7, 55),
    ]);

    LeaveBalance::create([
        'user_id' => $staff->id,
        'year' => (int) today()->year,
        'quota_days' => 12,
        'used_days' => 3,
    ]);

    return compact('branch', 'staff', 'shift');
}

it('menampilkan sapaan, shift hari ini, dan status presensi staf', function () {
    $data = staffDashFixtures();

    $html = $this->actingAs($data['staff'])->get(route('staff.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="today-shift"')
        ->toContain('Pagi Staf')
        ->toContain('08:00')
        ->toContain('16:00')
        ->toContain('data-card="today-attendance"')
        ->toContain('Hadir');
});

it('menampilkan sisa saldo cuti staf', function () {
    $data = staffDashFixtures();

    $html = $this->actingAs($data['staff'])->get(route('staff.dashboard'))->assertOk()->getContent();

    expect($html)->toMatch('/data-card="leave-balance"[^>]*>.*?9/s');
});

it('menampilkan pintasan presensi dan cuti', function () {
    $data = staffDashFixtures();

    $html = $this->actingAs($data['staff'])->get(route('staff.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain(route('attendance.index'))
        ->toContain(route('leaves.create'))
        ->toContain('data-shortcuts="staf"');
});
