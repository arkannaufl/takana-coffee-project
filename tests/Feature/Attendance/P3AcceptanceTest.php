<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

function p3AcceptanceFixtures(): array
{
    $branch = Branch::factory()->create([
        'latitude' => -6.1930000,
        'longitude' => 106.8800000,
        'radius_m' => 150,
    ]);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $shift = Shift::create([
        'name' => 'P3 Acceptance '.fake()->unique()->numerify('####'),
        'start_time' => now()->subMinutes(10)->format('H:i'),
        'end_time' => now()->addHours(2)->format('H:i'),
        'crosses_midnight' => false,
    ]);
    $schedule = ShiftSchedule::create([
        'user_id' => $staff->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => today(),
        'created_by' => $ops->id,
    ]);

    return compact('branch', 'ops', 'staff', 'shift', 'schedule');
}

test('alur penuh P3 check-in checkout dan rekap berjalan', function () {
    $data = p3AcceptanceFixtures();
    $selfie = UploadedFile::fake()->image('p3-selfie.jpg', 800, 800);

    $this->actingAs($data['staff'])->post('/attendance/check-in', [
        'work_date' => today()->toDateString(),
        'latitude' => '-6.1930000',
        'longitude' => '106.8800000',
        'check_in_reason' => 'Datang sesuai kondisi operasional.',
        'selfie' => $selfie,
    ])->assertRedirect('/attendance')->assertSessionHasNoErrors();

    $this->actingAs($data['staff'])->post('/attendance/check-out', [
        'latitude' => '-6.1930000',
        'longitude' => '106.8800000',
        'reason' => 'Checkout sesuai prosedur.',
        'selfie' => UploadedFile::fake()->image('p3-checkout.jpg', 800, 800),
    ])->assertRedirect('/attendance')->assertSessionHasNoErrors();

    $attendance = Attendance::where('user_id', $data['staff']->id)->sole();
    expect($attendance->check_in_at)->not->toBeNull()
        ->and($attendance->check_out_at)->not->toBeNull()
        ->and($attendance->check_in_attachment_id)->not->toBeNull()
        ->and($attendance->check_out_attachment_id)->not->toBeNull();

    $this->actingAs($data['ops'])->get('/attendance/report')
        ->assertOk()->assertSee($data['staff']->name);
    $this->actingAs($data['ops'])->get('/exports/attendances')
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('guard P3 menolak akses report untuk staf dan check-in di luar radius', function () {
    $data = p3AcceptanceFixtures();

    $this->actingAs($data['staff'])->get('/attendance/report')->assertForbidden();
    $this->actingAs($data['staff'])->get('/exports/attendances')->assertForbidden();
    $this->actingAs($data['staff'])->post('/attendance/check-in', [
        'work_date' => today()->toDateString(),
        'latitude' => '-6.2000000',
        'longitude' => '106.8900000',
        'selfie' => UploadedFile::fake()->image('outside.jpg'),
    ])->assertSessionHasErrors('latitude');

    expect(Attendance::where('user_id', $data['staff']->id)->exists())->toBeFalse();
});

test('halaman presensi authorized tidak error saat dirender', function () {
    $data = p3AcceptanceFixtures();

    $this->actingAs($data['staff'])->get('/attendance')->assertOk();
    $this->actingAs($data['staff'])->get('/attendance/check-in')->assertOk();
    $this->actingAs($data['ops'])->get('/attendance/report')->assertOk();
});
