<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Carbon\Carbon;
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
        ->and($attendance->check_out_attachment_id)->not->toBeNull()
        ->and($attendance->status)->toBe('pulang_cepat');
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

test('checkout lebih awal tanpa alasan tetap boleh dan tercatat pulang cepat', function () {
    $data = checkOutFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload([
        'reason' => null,
    ]))->assertRedirect('/attendance')->assertSessionHasNoErrors();

    expect($data['attendance']->fresh()->status)->toBe('pulang_cepat');
});

test('checkout shift malam memakai jadwal tanggal berikutnya', function () {
    $data = checkOutFixtures(true);

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload())
        ->assertRedirect('/attendance')->assertSessionHasNoErrors();

    expect($data['attendance']->fresh()->check_out_at)->not->toBeNull();
});

test('checkout malam setelah tengah malam menemukan attendance dari tanggal kerja sebelumnya', function () {
    $data = checkOutFixtures(true);
    $attendanceDate = $data['attendance']->work_date->copy();
    $tomorrow = $attendanceDate->copy()->addDay();
    $data['schedule']->update(['work_date' => $tomorrow]);
    $data['attendance']->update(['work_date' => $tomorrow]);
    Carbon::setTestNow($tomorrow->copy()->setTime(0, 15));

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload())
        ->assertRedirect('/attendance')->assertSessionHasNoErrors();

    expect($data['attendance']->fresh()->check_out_at->toDateString())->toBe($tomorrow->toDateString());
});

test('checkout terlambat di luar grace tanpa alasan ditolak', function () {
    $data = checkOutFixtures();
    $yesterday = today()->subDay();
    $data['schedule']->update(['work_date' => $yesterday]);
    $data['attendance']->update(['work_date' => $yesterday]);

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload([
        'reason' => null,
    ]))->assertSessionHasErrors('reason');
});

test('checkout kedua pada presensi yang sama ditolak', function () {
    $data = checkOutFixtures();

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload())
        ->assertRedirect('/attendance');
    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload())
        ->assertNotFound();
});

test('checkout melewati batas hari ditolak', function () {
    $data = checkOutFixtures();
    $data['attendance']->update(['work_date' => today()->subDays(10), 'check_in_at' => now()->subDays(10)]);

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload())
        ->assertSessionHasErrors('reason');

    expect($data['attendance']->fresh()->check_out_at)->toBeNull();
});

test('checkout lewat batas tanpa alasan ditolak dan dengan alasan diterima', function () {
    $data = checkOutFixtures();
    $data['shift']->update(['start_time' => '07:00', 'end_time' => '10:00']);
    Carbon::setTestNow(today()->setTime(11, 0));

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload(['reason' => null]))
        ->assertSessionHasErrors('reason');

    $this->actingAs($data['user'])->post('/attendance/check-out', checkOutPayload(['reason' => 'Menyelesaikan laporan penjualan harian']))
        ->assertRedirect('/attendance')
        ->assertSessionHasNoErrors();

    expect($data['attendance']->fresh()->check_out_at)->not->toBeNull();

    Carbon::setTestNow();
});
