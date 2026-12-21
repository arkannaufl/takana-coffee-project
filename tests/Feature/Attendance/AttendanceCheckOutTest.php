<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

function checkOutFixtures(bool $crossesMidnight = false): array
{
    $branch = Branch::factory()->create([
        'latitude' => -6.1930000,
        'longitude' => 106.8800000,
        'radius_m' => 150,
    ]);
    $user = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $shift = Shift::create([
        'name' => 'Checkout '.fake()->unique()->numerify('####'),
        'start_time' => $crossesMidnight ? '20:00' : now()->subHours(2)->format('H:i'),
        'end_time' => $crossesMidnight ? '00:00' : now()->addMinutes(30)->format('H:i'),
        'crosses_midnight' => $crossesMidnight,
    ]);
    $schedule = ShiftSchedule::create([
        'user_id' => $user->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => today(),
        'created_by' => $user->id,
    ]);
    $attendance = Attendance::create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'shift_schedule_id' => $schedule->id,
        'work_date' => today(),
        'check_in_at' => now()->subHour(),
        'status' => 'hadir',
        'is_auto_checkout' => false,
    ]);

    return compact('branch', 'user', 'shift', 'schedule', 'attendance');
}

function checkOutPayload(array $overrides = []): array
{
    return array_merge([
        'latitude' => '-6.1930000',
        'longitude' => '106.8800000',
        'reason' => 'Alasan checkout di luar jendela',
        'selfie' => UploadedFile::fake()->image('checkout.jpg', 800, 800),
    ], $overrides);
}

test('staf dapat checkout dalam radius dengan selfie', function () {
    $data = checkOutFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload())
        ->assertRedirect('/attendance')
        ->assertSessionHasNoErrors();

    $attendance = $data['attendance']->fresh();
    expect($attendance->check_out_at)->not->toBeNull()
        ->and($attendance->check_out_attachment_id)->not->toBeNull();
});

test('checkout di luar radius ditolak', function () {
    $data = checkOutFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload([
        'latitude' => '-6.2000000',
        'longitude' => '106.8900000',
    ]))->assertSessionHasErrors('latitude');

    expect($data['attendance']->fresh()->check_out_at)->toBeNull();
});

test('checkout tanpa selfie ditolak', function () {
    $data = checkOutFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload([
        'selfie' => null,
    ]))->assertSessionHasErrors('selfie');
});

test('checkout lebih awal tanpa alasan ditolak', function () {
    $data = checkOutFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload([
        'reason' => null,
    ]))->assertSessionHasErrors('reason');
});

test('checkout shift malam memakai jadwal tanggal berikutnya', function () {
    $data = checkOutFixtures(true);

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload())
        ->assertRedirect('/attendance')->assertSessionHasNoErrors();

    expect($data['attendance']->fresh()->check_out_at)->not->toBeNull();
});

test('checkout kedua pada presensi yang sama ditolak', function () {
    $data = checkOutFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload())
        ->assertRedirect('/attendance');
    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload())
        ->assertForbidden();
});
