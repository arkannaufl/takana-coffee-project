<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Setting;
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

test('manager tidak dapat melakukan check-in', function () {
    $data = checkInFixtures(['role' => 'manager', 'branch_id' => null, 'division' => 'operasional']);

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload([
        'branch_id' => $data['branch']->id,
    ]))->assertForbidden();

    expect(Attendance::where('user_id', $data['user']->id)->exists())->toBeFalse();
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

test('check-in sebelum jam shift ditolak', function () {
    $data = checkInFixtures();
    $data['shift']->update([
        'start_time' => now()->addMinutes(30)->format('H:i'),
        'end_time' => now()->addHours(4)->format('H:i'),
    ]);

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload())
        ->assertSessionHasErrors('work_date');

    expect(Attendance::where('user_id', $data['user']->id)->exists())->toBeFalse();
});

test('check-in melewati batas telat setting langsung dicatat alpha', function () {
    $data = checkInFixtures();
    $data['shift']->update([
        'start_time' => now()->subMinutes(45)->format('H:i'),
        'end_time' => now()->addHours(4)->format('H:i'),
    ]);

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload())
        ->assertSessionHasErrors('work_date');

    $attendance = Attendance::where('user_id', $data['user']->id)->sole();
    expect($attendance->status)->toBe('alpha')
        ->and($attendance->check_in_at)->toBeNull()
        ->and($attendance->quota_days_used)->toBe(1);
});

test('batas telat mengikuti setting bukan angka tetap', function () {
    $data = checkInFixtures();
    $data['shift']->update([
        'start_time' => now()->subMinutes(40)->format('H:i'),
        'end_time' => now()->addHours(4)->format('H:i'),
    ]);
    Setting::updateOrCreate(['key' => 'checkin_late_limit_minutes'], ['value' => '45', 'group' => 'number']);

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload())
        ->assertRedirect('/attendance')
        ->assertSessionHasNoErrors();

    expect(Attendance::where('user_id', $data['user']->id)->sole()->status)->toBe('terlambat');
});

test('presensi terbuka hari sebelumnya menghalangi check-in hari ini', function () {
    $data = checkInFixtures();
    Attendance::create([
        'user_id' => $data['user']->id,
        'branch_id' => $data['branch']->id,
        'work_date' => today()->subDay(),
        'check_in_at' => now()->subDay(),
        'status' => 'hadir',
    ]);

    $this->actingAs($data['user'])->post('/attendance/check-in', checkInPayload())
        ->assertSessionHasErrors('work_date');

    expect(Attendance::where('user_id', $data['user']->id)->whereDate('work_date', today())->exists())->toBeFalse();
});

test('halaman presensi menampilkan presensi terbuka dan tombol checkout', function () {
    $data = checkInFixtures();
    Attendance::create([
        'user_id' => $data['user']->id,
        'branch_id' => $data['branch']->id,
        'work_date' => today()->subDay(),
        'check_in_at' => now()->subDay(),
        'status' => 'hadir',
    ]);

    $this->actingAs($data['user'])->get('/attendance')
        ->assertOk()
        ->assertSee('belum di-checkout')
        ->assertSee(route('attendance.check-out'), false);
});
