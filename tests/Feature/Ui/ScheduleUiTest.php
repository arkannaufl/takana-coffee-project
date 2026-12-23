<?php

use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-15 09:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function scheduleUiFixtures(): array
{
    $branch = Branch::factory()->create(['name' => 'Cabang Jadwal']);
    $manager = User::factory()->create([
        'role' => 'manager',
        'division' => 'operasional',
        'branch_id' => $branch->id,
        'is_active' => true,
    ]);
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['tukar_shift'],
        'is_active' => true,
    ]);
    $shift = Shift::query()->create([
        'name' => 'Pagi',
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'crosses_midnight' => false,
    ]);

    ShiftSchedule::query()->create([
        'user_id' => $staff->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => '2026-12-16',
        'created_by' => $manager->id,
    ]);

    return compact('branch', 'manager', 'staff', 'shift');
}

it('menampilkan jadwal dengan filter tanggal dan cabang', function () {
    $data = scheduleUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('schedules.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-filter="schedules"')
        ->toContain('data-schedule-row=')
        ->toContain('Pagi')
        ->toContain('Cabang Jadwal');
});

it('menampilkan form jadwal dengan pilihan staf, shift, cabang, tanggal', function () {
    $data = scheduleUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('schedules.create'))->assertOk()->getContent();

    expect($html)
        ->toContain('name="user_id"')
        ->toContain('name="shift_id"')
        ->toContain('name="branch_id"')
        ->toContain('name="work_date"');
});

it('menampilkan daftar shift dengan badge lewat tengah malam', function () {
    $data = scheduleUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('shifts.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-shift-row=')
        ->toContain('Lewat tengah malam')
        ->toContain('08:00');
});

it('menampilkan pengajuan tukar shift dengan status dan aksi batal', function () {
    $data = scheduleUiFixtures();

    $html = $this->actingAs($data['staff'])->get(route('shift-swaps.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('Tukar Shift')
        ->toContain('Ajukan Tukar Shift');
});
