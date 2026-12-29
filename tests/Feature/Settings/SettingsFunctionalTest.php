<?php

use App\Jobs\MarkAbsentAttendance;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\PurchaseRequest;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Policies\PurchaseDecisionPolicy;
use App\Services\LeaveBalanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

/**
 * Audit: setiap nilai di halaman Pengaturan harus benar-benar mengubah perilaku,
 * bukan sekadar tersimpan di tabel settings.
 */
function sfBranch(): Branch
{
    return Branch::factory()->create([
        'latitude' => -6.1930000,
        'longitude' => 106.8800000,
        'radius_m' => 150,
    ]);
}

function sfSchedule(Branch $branch, User $user, string $start, string $end): ShiftSchedule
{
    $shift = Shift::create([
        'name' => 'Audit '.fake()->unique()->numerify('####'),
        'start_time' => $start,
        'end_time' => $end,
        'crosses_midnight' => false,
    ]);

    return ShiftSchedule::create([
        'user_id' => $user->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => today(),
        'created_by' => $user->id,
    ]);
}

function sfPayload(array $overrides = []): array
{
    return array_merge([
        'work_date' => today()->toDateString(),
        'latitude' => '-6.1930000',
        'longitude' => '106.8800000',
        'check_in_reason' => 'Alasan keterlambatan valid',
        'reason' => null,
        'selfie' => UploadedFile::fake()->image('selfie.jpg', 800, 800),
    ], $overrides);
}

test('kuota cuti mengikuti setting', function () {
    Setting::put('cuti_quota_days', 8);
    $user = User::factory()->create(['role' => 'staf', 'is_active' => true]);

    $balance = app(LeaveBalanceService::class)->forUser($user, (int) now()->year);

    expect($balance->quota_days)->toBe(8);
});

test('batas telat check-in mengikuti setting', function () {
    Setting::put('checkin_late_limit_minutes', 5);
    $branch = sfBranch();
    $user = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    sfSchedule($branch, $user, '07:00', '16:00');
    Carbon::setTestNow(today()->setTime(7, 10));

    $this->actingAs($user)->post('/attendance/check-in', sfPayload())
        ->assertSessionHasErrors('work_date');

    expect(Attendance::where('user_id', $user->id)->sole()->status)->toBe('alpha');
    Carbon::setTestNow();
});

test('batas alasan checkout mengikuti setting', function () {
    Setting::put('checkout_reason_grace_minutes', 0);
    $branch = sfBranch();
    $user = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $schedule = sfSchedule($branch, $user, '07:00', '16:00');
    Attendance::create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'shift_schedule_id' => $schedule->id,
        'work_date' => today(),
        'check_in_at' => today()->setTime(7, 0),
        'status' => 'hadir',
    ]);
    Carbon::setTestNow(today()->setTime(16, 10));

    $this->actingAs($user)->post('/attendance/check-out', sfPayload())
        ->assertSessionHasErrors('reason');

    Setting::put('checkout_reason_grace_minutes', 60);

    $this->actingAs($user)->post('/attendance/check-out', sfPayload())
        ->assertSessionHasNoErrors();

    expect(Attendance::where('user_id', $user->id)->sole()->check_out_at)->not->toBeNull();
    Carbon::setTestNow();
});

test('batas hari checkout mengikuti setting', function () {
    Setting::put('checkout_max_days', 1);
    $branch = sfBranch();
    $user = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $schedule = sfSchedule($branch, $user, '07:00', '16:00');
    $attendance = Attendance::create([
        'user_id' => $user->id,
        'branch_id' => $branch->id,
        'shift_schedule_id' => $schedule->id,
        'work_date' => today()->subDays(2),
        'check_in_at' => now()->subDays(2)->setTime(7, 5),
        'status' => 'terlambat',
    ]);

    (new MarkAbsentAttendance(today()))->handle();

    expect($attendance->fresh()->status)->toBe('alpha');
});

test('ambang persetujuan pengajuan mengikuti setting', function () {
    $branch = sfBranch();
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);

    $purchase = PurchaseRequest::create([
        'code' => 'PR-AUDIT-1',
        'branch_id' => $branch->id,
        'requested_by' => $staff->id,
        'status' => 'menunggu',
        'total_requested' => 600000,
    ]);

    $policy = new PurchaseDecisionPolicy;

    Setting::put('approval_threshold', 500000);
    expect($policy->decide($admin, $purchase))->toBeTrue()
        ->and($policy->decide($purchasing, $purchase))->toBeFalse();

    Setting::put('approval_threshold', 700000);
    expect($policy->decide($admin, $purchase))->toBeFalse()
        ->and($policy->decide($purchasing, $purchase))->toBeTrue();
});

test('radius presensi bawaan dipakai sebagai nilai awal form cabang', function () {
    Setting::put('attendance_radius_default', 175);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)->get(route('branches.index'))
        ->assertOk()
        ->assertSee('name="radius_m"', false)
        ->assertSee('value="175"', false);
});
