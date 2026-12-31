<?php

use App\Jobs\MarkAbsentAttendance;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Services\LeaveBalanceService;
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

test('presensi terbuka melewati batas hari ditutup sebagai alpha', function () {
    $data = jobFixtures();
    $workDate = today()->subDays(10);
    $attendance = Attendance::create([
        'user_id' => $data['user']->id,
        'branch_id' => $data['branch']->id,
        'shift_schedule_id' => $data['schedule']->id,
        'work_date' => $workDate,
        'check_in_at' => $workDate->copy()->setTime(7, 5),
        'status' => 'terlambat',
    ]);
    $balance = app(LeaveBalanceService::class)->forUser($data['user'], (int) $workDate->year);

    (new MarkAbsentAttendance(today()))->handle();

    $fresh = $attendance->fresh();
    expect($fresh->status)->toBe('alpha')
        ->and($fresh->check_out_at)->not->toBeNull()
        ->and($fresh->check_out_reason)->toContain('tidak checkout')
        ->and($balance->fresh()->used_days)->toBe(1);
});

test('presensi terbuka dalam batas hari dibiarkan terbuka', function () {
    $data = jobFixtures();
    $attendance = Attendance::create([
        'user_id' => $data['user']->id,
        'branch_id' => $data['branch']->id,
        'shift_schedule_id' => $data['schedule']->id,
        'work_date' => today()->subDay(),
        'check_in_at' => now()->subDay(),
        'status' => 'hadir',
    ]);

    (new MarkAbsentAttendance(today()))->handle();

    expect($attendance->fresh()->status)->toBe('hadir')
        ->and($attendance->fresh()->check_out_at)->toBeNull();
});
