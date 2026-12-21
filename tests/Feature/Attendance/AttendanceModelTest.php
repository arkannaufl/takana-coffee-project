<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function attendanceFixtures(): array
{
    $branch = Branch::factory()->create();
    $user = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
    ]);
    $shift = Shift::create([
        'name' => 'Pagi Presensi',
        'start_time' => '07:00',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ]);
    $schedule = ShiftSchedule::create([
        'user_id' => $user->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => now()->toDateString(),
        'created_by' => $user->id,
    ]);

    return compact('branch', 'user', 'shift', 'schedule');
}

test('attendance menyimpan status dan cast boolean', function () {
    $data = attendanceFixtures();

    $attendance = Attendance::create([
        'user_id' => $data['user']->id,
        'branch_id' => $data['branch']->id,
        'shift_schedule_id' => $data['schedule']->id,
        'work_date' => now()->toDateString(),
        'status' => 'hadir',
        'is_auto_checkout' => false,
        'check_in_lat' => -6.1930,
        'check_in_lng' => 106.8800,
        'check_in_distance_m' => 12.5,
    ]);

    expect($attendance->status)->toBe('hadir')
        ->and($attendance->is_auto_checkout)->toBeFalse()
        ->and($attendance->shiftSchedule->id)->toBe($data['schedule']->id)
        ->and($attendance->branch->id)->toBe($data['branch']->id);
});

test('attendance menolak duplikasi user dan tanggal', function () {
    $data = attendanceFixtures();
    $attributes = [
        'user_id' => $data['user']->id,
        'branch_id' => $data['branch']->id,
        'shift_schedule_id' => $data['schedule']->id,
        'work_date' => now()->toDateString(),
        'status' => 'hadir',
        'is_auto_checkout' => false,
    ];

    Attendance::create($attributes);

    expect(fn () => Attendance::create($attributes))->toThrow(QueryException::class);
});

test('attendance punya relasi user dan shift schedule', function () {
    $data = attendanceFixtures();
    $attendance = Attendance::create([
        'user_id' => $data['user']->id,
        'branch_id' => $data['branch']->id,
        'shift_schedule_id' => $data['schedule']->id,
        'work_date' => now()->toDateString(),
        'status' => 'hadir',
        'is_auto_checkout' => false,
    ]);

    expect($attendance->user->id)->toBe($data['user']->id)
        ->and($attendance->shiftSchedule->id)->toBe($data['schedule']->id);
});
