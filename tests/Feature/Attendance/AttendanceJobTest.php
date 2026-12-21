<?php

use App\Jobs\AutoCheckoutAttendance;
use App\Jobs\MarkAbsentAttendance;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function jobFixtures(bool $crossesMidnight = false): array
{
    $branch = Branch::factory()->create();
    $user = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);
    $shift = Shift::create([
        'name' => 'Job '.fake()->unique()->numerify('####'),
        'start_time' => $crossesMidnight ? '20:00' : '07:00',
        'end_time' => $crossesMidnight ? '00:00' : '16:00',
        'crosses_midnight' => $crossesMidnight,
    ]);
    $schedule = ShiftSchedule::create([
        'user_id' => $user->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => today(),
        'created_by' => $user->id,
    ]);

    return compact('branch', 'user', 'shift', 'schedule');
}

test('auto-checkout menutup presensi yang melewati grace period', function () {
    $data = jobFixtures();
    $attendance = Attendance::create([
        'user_id' => $data['user']->id,
        'branch_id' => $data['branch']->id,
        'shift_schedule_id' => $data['schedule']->id,
        'work_date' => today(),
        'check_in_at' => now()->subHours(10),
        'status' => 'hadir',
        'is_auto_checkout' => false,
    ]);

    (new AutoCheckoutAttendance(now()->addDay()))->handle();

    expect($attendance->fresh()->check_out_at)->not->toBeNull()
        ->and($attendance->fresh()->is_auto_checkout)->toBeTrue()
        ->and($attendance->fresh()->check_out_reason)->toContain('autocheckout by system');
});

test('auto-checkout tidak mengubah presensi yang sudah checkout', function () {
    $data = jobFixtures();
    $attendance = Attendance::create([
        'user_id' => $data['user']->id,
        'branch_id' => $data['branch']->id,
        'shift_schedule_id' => $data['schedule']->id,
        'work_date' => today(),
        'check_in_at' => now()->subHours(10),
        'check_out_at' => now()->subHours(1),
        'status' => 'hadir',
        'is_auto_checkout' => false,
    ]);
    $existing = $attendance->check_out_at;

    (new AutoCheckoutAttendance(now()->addDay()))->handle();

    expect($attendance->fresh()->check_out_at->equalTo($existing))->toBeTrue()
        ->and($attendance->fresh()->is_auto_checkout)->toBeFalse();
});

test('mark absent membuat alpha untuk jadwal tanpa presensi', function () {
    $data = jobFixtures();

    (new MarkAbsentAttendance(today()))->handle();

    expect(Attendance::where('user_id', $data['user']->id)->sole()->status)->toBe('alpha');
});

test('mark absent idempotent dan tidak membuat alpha ganda', function () {
    $data = jobFixtures();

    (new MarkAbsentAttendance(today()))->handle();
    (new MarkAbsentAttendance(today()))->handle();

    expect(Attendance::where('user_id', $data['user']->id)->whereDate('work_date', today())->count())->toBe(1);
});
