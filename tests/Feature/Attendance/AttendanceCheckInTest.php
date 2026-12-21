<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

function checkInFixtures(array $userAttributes = []): array
{
    $branch = Branch::factory()->create([
        'latitude' => -6.1930000,
        'longitude' => 106.8800000,
        'radius_m' => 150,
    ]);
    $user = User::factory()->create(array_merge([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_active' => true,
    ], $userAttributes));
    $shift = Shift::create([
        'name' => 'Checkin '.fake()->unique()->numerify('####'),
        'start_time' => now()->subMinutes(10)->format('H:i'),
        'end_time' => now()->addHours(2)->format('H:i'),
        'crosses_midnight' => false,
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

function checkInPayload(array $overrides = []): array
{
    return array_merge([
        'work_date' => today()->toDateString(),
        'latitude' => '-6.1930000',
        'longitude' => '106.8800000',
        'check_in_reason' => 'Alasan keterlambatan valid',
        'selfie' => UploadedFile::fake()->image('selfie.jpg', 800, 800),
    ], $overrides);
}

test('staf dapat check-in dalam radius dengan selfie', function () {
    $data = checkInFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload())
        ->assertRedirect('/attendance')
        ->assertSessionHasNoErrors();

    $attendance = Attendance::where('user_id', $data['user']->id)->sole();
    expect($attendance->branch_id)->toBe($data['branch']->id)
        ->and($attendance->shift_schedule_id)->toBe($data['schedule']->id)
        ->and($attendance->check_in_at)->not->toBeNull()
        ->and($attendance->check_in_attachment_id)->not->toBeNull();
});

test('check-in di luar radius ditolak dengan jarak aktual', function () {
    $data = checkInFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload([
        'latitude' => '-6.2000000',
        'longitude' => '106.8900000',
    ]))->assertSessionHasErrors('latitude');

    expect(Attendance::where('user_id', $data['user']->id)->exists())->toBeFalse();
});

test('check-in tanpa selfie ditolak', function () {
    $data = checkInFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload([
        'selfie' => null,
    ]))->assertSessionHasErrors('selfie');
});

test('manager wajib memilih cabang saat check-in', function () {
    $data = checkInFixtures(['role' => 'manager', 'branch_id' => null, 'division' => 'operasional']);
    $data['schedule']->update(['branch_id' => null]);

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload([
        'branch_id' => $data['branch']->id,
    ]))->assertRedirect('/attendance')->assertSessionHasNoErrors();

    expect(Attendance::where('user_id', $data['user']->id)->sole()->branch_id)->toBe($data['branch']->id);
});

test('check-in tanpa jadwal ditolak', function () {
    $data = checkInFixtures();
    $data['schedule']->delete();

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload())
        ->assertSessionHasErrors('work_date');
});

test('check-in telat tanpa alasan ditolak', function () {
    $data = checkInFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload([
        'check_in_reason' => null,
    ]))->assertSessionHasErrors('check_in_reason');
});

test('user nonaktif tidak dapat check-in', function () {
    $data = checkInFixtures(['is_active' => false]);

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload())
        ->assertForbidden();
});

test('check-in kedua pada tanggal sama ditolak', function () {
    $data = checkInFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload())
        ->assertRedirect('/attendance');
    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload())
        ->assertSessionHasErrors('work_date');
});
