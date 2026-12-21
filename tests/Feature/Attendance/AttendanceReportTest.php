<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function reportFixtures(): array
{
    $branch = Branch::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);
    $shift = Shift::create([
        'name' => 'Report '.fake()->unique()->numerify('####'),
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
        'status' => 'hadir',
        'check_in_at' => now()->setTime(7, 0),
        'check_out_at' => now()->setTime(16, 0),
        'is_auto_checkout' => false,
    ]);

    return compact('branch', 'admin', 'ops', 'staff', 'shift', 'schedule', 'attendance');
}

test('admin dapat melihat rekap presensi dengan filter status', function () {
    $data = reportFixtures();
    Attendance::create([
        'user_id' => $data['staff']->id,
        'branch_id' => $data['branch']->id,
        'shift_schedule_id' => $data['schedule']->id,
        'work_date' => today()->subDay(),
        'status' => 'alpha',
        'is_auto_checkout' => false,
    ]);

    $this->actingAs($data['admin'])->get('/attendance/report?status=hadir')
        ->assertOk()
        ->assertSee($data['staff']->name)
        ->assertSee('name="status"', false)
        ->assertSee('value="hadir"', false);
});

test('halaman rekap menyediakan filter yang sama dengan export', function () {
    $data = reportFixtures();

    $this->actingAs($data['admin'])->get('/attendance/report')
        ->assertOk()
        ->assertSee('name="status"', false)
        ->assertSee('name="branch_id"', false)
        ->assertSee('name="from"', false)
        ->assertSee('name="to"', false);
});
test('manager ops dapat melihat rekap presensi', function () {
    $data = reportFixtures();

    $this->actingAs($data['ops'])->get('/attendance/report')
        ->assertOk()
        ->assertSee($data['staff']->name);
});

test('role lain tidak dapat melihat rekap presensi', function () {
    $data = reportFixtures();
    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);

    $this->actingAs($finance)->get('/attendance/report')->assertForbidden();
});

test('export presensi menghasilkan xlsx dengan header dan filter status', function () {
    $data = reportFixtures();

    $response = $this->actingAs($data['admin'])->get('/exports/attendances?status=hadir');

    $response->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect(substr($response->streamedContent(), 0, 2))->toBe('PK');
});

test('staf tidak dapat export presensi', function () {
    $data = reportFixtures();

    $this->actingAs($data['staff'])->get('/exports/attendances')->assertForbidden();
});
