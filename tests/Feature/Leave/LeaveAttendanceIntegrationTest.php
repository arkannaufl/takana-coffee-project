<?php

use App\Enums\AttachmentKind;
use App\Jobs\MarkAbsentAttendance;
use App\Models\Attachment;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function integrationFixtures(): array
{
    $branch = Branch::factory()->create();
    $employee = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_active' => true,
    ]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $shift = Shift::create([
        'name' => 'Integrasi '.fake()->unique()->numerify('####'),
        'start_time' => '07:00',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ]);
    $schedule = ShiftSchedule::create([
        'user_id' => $employee->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => '2026-12-22',
        'created_by' => $admin->id,
    ]);
    ShiftSchedule::create([
        'user_id' => $employee->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => '2026-12-23',
        'created_by' => $admin->id,
    ]);
    $balance = LeaveBalance::create([
        'user_id' => $employee->id,
        'year' => 2026,
        'quota_days' => 12,
        'used_days' => 0,
    ]);

    return compact('branch', 'employee', 'admin', 'shift', 'schedule', 'balance');
}

function integrationLeave(User $user, string $type = 'cuti', int $days = 2): LeaveRequest
{
    return LeaveRequest::create([
        'user_id' => $user->id,
        'type' => $type,
        'start_date' => '2026-12-22',
        'end_date' => '2026-12-'.(21 + $days),
        'days_count' => $days,
        'reason' => 'Keperluan keluarga penting',
        'status' => 'menunggu',
        'is_beyond_balance' => false,
    ]);
}

test('alpha memotong saldo satu hari sekali walau job dijalankan berulang', function () {
    $data = integrationFixtures();

    (new MarkAbsentAttendance(CarbonImmutable::parse('2026-12-22')))->handle();
    (new MarkAbsentAttendance(CarbonImmutable::parse('2026-12-22')))->handle();

    expect(Attendance::where('user_id', $data['employee']->id)->sole()->status)->toBe('alpha')
        ->and($data['balance']->fresh()->used_days)->toBe(1);
});

test('approval cuti membuat presensi cuti pada setiap tanggal', function () {
    $data = integrationFixtures();
    $leave = integrationLeave($data['employee'], 'cuti', 2);

    $this->actingAs($data['admin'])
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    $rows = Attendance::query()
        ->where('user_id', $data['employee']->id)
        ->orderBy('work_date')
        ->get();

    expect($rows)->toHaveCount(2)
        ->and($rows->pluck('status')->all())->toBe(['cuti', 'cuti'])
        ->and($rows->pluck('leave_request_id')->unique()->all())->toBe([$leave->id])
        ->and($data['balance']->fresh()->used_days)->toBe(2);
});

test('approval izin tanpa bukti memotong kuota dan membuat presensi izin', function () {
    $data = integrationFixtures();
    $leave = integrationLeave($data['employee'], 'izin', 1);

    $this->actingAs($data['admin'])
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    expect(Attendance::query()->where('user_id', $data['employee']->id)->sole()->status)->toBe('izin')
        ->and($data['balance']->fresh()->used_days)->toBe(1);
});

test('approval izin dengan bukti tidak memotong kuota', function () {
    $data = integrationFixtures();
    $leave = integrationLeave($data['employee'], 'izin', 1);
    Attachment::create([
        'user_id' => $data['employee']->id,
        'attachable_type' => LeaveRequest::class,
        'attachable_id' => $leave->id,
        'kind' => AttachmentKind::BuktiIzin,
        'disk' => 'local',
        'path' => 'private/bukti.jpg',
        'original_name' => 'bukti.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 100,
    ]);

    $this->actingAs($data['admin'])
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    expect(Attendance::query()->where('user_id', $data['employee']->id)->sole()->status)->toBe('izin')
        ->and($data['balance']->fresh()->used_days)->toBe(0);
});

test('scheduler tidak membuat alpha pada tanggal yang sudah cuti', function () {
    $data = integrationFixtures();
    $leave = integrationLeave($data['employee'], 'cuti', 2);

    $this->actingAs($data['admin'])
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    (new MarkAbsentAttendance(CarbonImmutable::parse('2026-12-22')))->handle();
    (new MarkAbsentAttendance(CarbonImmutable::parse('2026-12-23')))->handle();

    $rows = Attendance::query()->where('user_id', $data['employee']->id)->get();

    expect($rows)->toHaveCount(2)
        ->and($rows->where('status', 'alpha')->count())->toBe(0)
        ->and($data['balance']->fresh()->used_days)->toBe(2);
});

test('koreksi alpha ke hadir mengembalikan saldo tanpa double count', function () {
    $data = integrationFixtures();
    (new MarkAbsentAttendance(CarbonImmutable::parse('2026-12-22')))->handle();
    $attendance = Attendance::query()->where('user_id', $data['employee']->id)->sole();

    $this->actingAs($data['admin'])->put(route('attendance.correct', $attendance), [
        'status' => 'hadir',
        'check_out_reason' => 'Koreksi berdasarkan bukti kehadiran.',
    ])->assertRedirect('/attendance/report')->assertSessionHasNoErrors();

    expect($attendance->fresh()->status)->toBe('hadir')
        ->and($data['balance']->fresh()->used_days)->toBe(0);

    $this->actingAs($data['admin'])->put(route('attendance.correct', $attendance), [
        'status' => 'hadir',
        'check_out_reason' => 'Koreksi ulang tanpa perubahan status.',
    ])->assertRedirect('/attendance/report');

    expect($data['balance']->fresh()->used_days)->toBe(0);
});

test('koreksi non alpha ke alpha menambah saldo sekali', function () {
    $data = integrationFixtures();
    $attendance = Attendance::create([
        'user_id' => $data['employee']->id,
        'branch_id' => $data['branch']->id,
        'shift_schedule_id' => $data['schedule']->id,
        'work_date' => '2026-12-22',
        'check_in_at' => now(),
        'status' => 'hadir',
    ]);

    $this->actingAs($data['admin'])->put(route('attendance.correct', $attendance), [
        'status' => 'alpha',
        'check_out_reason' => 'Koreksi menjadi alpha tanpa presensi.',
    ])->assertRedirect('/attendance/report');

    expect($data['balance']->fresh()->used_days)->toBe(1);

    $this->actingAs($data['admin'])->put(route('attendance.correct', $attendance), [
        'status' => 'alpha',
        'check_out_reason' => 'Koreksi alpha diulang tanpa perubahan.',
    ])->assertRedirect('/attendance/report');

    expect($data['balance']->fresh()->used_days)->toBe(1);
});

test('approval leave menolak jika tanggal sudah berisi presensi manual', function () {
    $data = integrationFixtures();
    $attendance = Attendance::create([
        'user_id' => $data['employee']->id,
        'branch_id' => $data['branch']->id,
        'shift_schedule_id' => $data['schedule']->id,
        'work_date' => '2026-12-22',
        'check_in_at' => now(),
        'status' => 'hadir',
    ]);
    $leave = integrationLeave($data['employee'], 'cuti', 2);

    $this->actingAs($data['admin'])
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertSessionHasErrors('decision');

    expect($leave->fresh()->status->value)->toBe('menunggu')
        ->and($attendance->fresh()->status)->toBe('hadir')
        ->and($attendance->fresh()->leave_request_id)->toBeNull()
        ->and($data['balance']->fresh()->used_days)->toBe(0);
});
