<?php

use App\Enums\LeaveStatus;
use App\Jobs\MarkAbsentAttendance;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function acceptanceFixtures(): array
{
    $branch = Branch::factory()->create(['name' => 'Cabang P4']);

    return [
        'branch' => $branch,
        'admin' => User::factory()->create(['role' => 'admin', 'is_active' => true]),
        'ops' => User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $branch->id, 'is_active' => true]),
        'finance' => User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]),
        'staff' => User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]),
    ];
}

function acceptancePayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'cuti',
        'start_date' => '2026-12-24',
        'end_date' => '2026-12-26',
        'reason' => 'Acara keluarga di luar kota',
    ], $overrides);
}

function acceptanceSubmit(array $data, array $overrides = []): LeaveRequest
{
    test()->actingAs($data['staff'])
        ->post(route('leaves.store'), acceptancePayload($overrides))
        ->assertRedirect(route('leaves.index'));

    return LeaveRequest::query()->latest('id')->firstOrFail();
}

function acceptanceDecide(User $approver, LeaveRequest $leave, string $decision = 'disetujui', ?string $note = null): void
{
    test()->actingAs($approver)->post(route('leaves.decide', $leave), array_filter([
        'decision' => $decision,
        'decision_note' => $note,
    ]));
}

test('alur P4 utuh: pengajuan cuti, persetujuan, saldo, presensi, rekap, dan export', function () {
    $data = acceptanceFixtures();

    $leave = acceptanceSubmit($data);
    expect($leave->days_count)->toBe(3)
        ->and($leave->status)->toBe(LeaveStatus::Menunggu);

    $this->actingAs($data['ops'])->get(route('leaves.show', $leave))
        ->assertOk()
        ->assertSee('Acara keluarga di luar kota');

    $this->actingAs($data['ops'])
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    expect($leave->fresh()->status)->toBe(LeaveStatus::Disetujui);

    $balance = LeaveBalance::query()->where('user_id', $data['staff']->id)->where('year', 2026)->sole();
    expect($balance->used_days)->toBe(3);

    $attendances = Attendance::query()->where('leave_request_id', $leave->id)->orderBy('work_date')->get();
    expect($attendances)->toHaveCount(3)
        ->and($attendances->pluck('status')->unique()->all())->toBe(['cuti'])
        ->and($attendances->pluck('balance_days')->all())->toBe([1, 1, 1]);

    $this->actingAs($data['admin'])->get(route('leaves.report', ['status' => 'cuti']))
        ->assertOk()
        ->assertSee($data['staff']->name)
        ->assertSee('Cuti/Izin/Sakit')
        ->assertSee('2026-12-24')
        ->assertSee('2026-12-26')
        ->assertSee(route('leaves.show', $leave), false);

    $export = $this->actingAs($data['admin'])->get('/exports/leave_report?status=cuti');
    $export->assertOk();
    expect(substr($export->streamedContent(), 0, 2))->toBe('PK');
});

test('role tidak berwenang ditolak dari pengajuan dan keputusan', function () {
    $data = acceptanceFixtures();
    $leave = acceptanceSubmit($data);

    $this->actingAs($data['admin'])->post(route('leaves.store'), acceptancePayload())->assertForbidden();
    $this->actingAs($data['staff'])->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])->assertForbidden();
    $this->actingAs($data['finance'])->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])->assertForbidden();

    expect($leave->fresh()->status)->toBe(LeaveStatus::Menunggu);
});

test('surat dokter invalid dan surat pada cuti ditolak', function () {
    Storage::fake('local');
    $data = acceptanceFixtures();

    $this->actingAs($data['staff'])
        ->post(route('leaves.store'), acceptancePayload([
            'type' => 'sakit',
            'doctor_letter' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('doctor_letter');

    $this->actingAs($data['staff'])
        ->post(route('leaves.store'), acceptancePayload([
            'doctor_letter' => UploadedFile::fake()->image('surat.jpg'),
        ]))
        ->assertSessionHasErrors('doctor_letter');

    expect(LeaveRequest::query()->count())->toBe(0);
});

test('saldo habis tetap disetujui dengan tanda over balance', function () {
    $data = acceptanceFixtures();
    Setting::put('cuti_quota_days', 1);
    $leave = acceptanceSubmit($data);

    acceptanceDecide($data['ops'], $leave);

    expect($leave->fresh()->is_beyond_balance)->toBeTrue();

    $balance = LeaveBalance::query()->where('user_id', $data['staff']->id)->where('year', 2026)->sole();
    expect($balance->used_days)->toBe(3);
});

test('sakit dengan surat dokter tidak memotong saldo dan lampiran tampil signed', function () {
    Storage::fake('local');
    $data = acceptanceFixtures();

    $this->actingAs($data['staff'])->post(route('leaves.store'), acceptancePayload([
        'type' => 'sakit',
        'doctor_letter' => UploadedFile::fake()->image('surat.jpg'),
    ]))->assertRedirect(route('leaves.index'));

    $leave = LeaveRequest::query()->sole();
    acceptanceDecide($data['ops'], $leave);

    expect(LeaveBalance::query()->where('user_id', $data['staff']->id)->where('year', 2026)->sole()->used_days)->toBe(0)
        ->and(Attendance::query()->where('leave_request_id', $leave->id)->pluck('status')->unique()->all())->toBe(['sakit']);

    $this->actingAs($data['admin'])->get('/leaves/report?status=sakit')
        ->assertOk()
        ->assertSee('signature=', false)
        ->assertDontSee('private/', false);
});

test('keputusan kedua pada pengajuan yang sama ditolak', function () {
    $data = acceptanceFixtures();
    $leave = acceptanceSubmit($data);

    acceptanceDecide($data['ops'], $leave);
    $this->actingAs($data['ops'])
        ->post(route('leaves.decide', $leave), ['decision' => 'ditolak', 'decision_note' => 'Terlambat memutuskan pengajuan.'])
        ->assertStatus(422);

    expect($leave->fresh()->status)->toBe(LeaveStatus::Disetujui)
        ->and(LeaveBalance::query()->where('user_id', $data['staff']->id)->where('year', 2026)->sole()->used_days)->toBe(3);
});

test('alpha idempotent memotong saldo sekali dan koreksi mengembalikan saldo', function () {
    $data = acceptanceFixtures();
    $shift = Shift::create(['name' => 'Pagi P4', 'start_time' => '07:00', 'end_time' => '16:00', 'crosses_midnight' => false]);
    ShiftSchedule::create([
        'user_id' => $data['staff']->id,
        'shift_id' => $shift->id,
        'branch_id' => $data['branch']->id,
        'work_date' => '2026-12-23',
        'created_by' => $data['ops']->id,
    ]);

    (new MarkAbsentAttendance(CarbonImmutable::parse('2026-12-23')))->handle();
    (new MarkAbsentAttendance(CarbonImmutable::parse('2026-12-23')))->handle();

    $attendance = Attendance::query()->where('user_id', $data['staff']->id)->sole();
    expect($attendance->status)->toBe('alpha')
        ->and($attendance->balance_days)->toBe(1)
        ->and(LeaveBalance::query()->where('user_id', $data['staff']->id)->where('year', 2026)->sole()->used_days)->toBe(1);

    $this->actingAs($data['admin'])->put("/attendance/{$attendance->id}/correct", [
        'status' => 'hadir',
        'check_out_reason' => 'Koreksi berdasarkan bukti presensi.',
    ])->assertRedirect(route('attendance.report'));

    expect($attendance->fresh()->balance_days)->toBe(0)
        ->and(LeaveBalance::query()->where('user_id', $data['staff']->id)->where('year', 2026)->sole()->used_days)->toBe(0);
});

test('presensi manual yang sudah ada menghalangi persetujuan cuti', function () {
    $data = acceptanceFixtures();
    Attendance::create([
        'user_id' => $data['staff']->id,
        'branch_id' => $data['branch']->id,
        'work_date' => '2026-12-24',
        'status' => 'hadir',
        'check_in_at' => '2026-12-24 07:00:00',
        'is_auto_checkout' => false,
    ]);
    $leave = acceptanceSubmit($data);

    $this->actingAs($data['ops'])
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertSessionHasErrors('decision');

    expect($leave->fresh()->status)->toBe(LeaveStatus::Menunggu)
        ->and(Attendance::query()->where('user_id', $data['staff']->id)->count())->toBe(1)
        ->and(LeaveBalance::query()->where('user_id', $data['staff']->id)->where('year', 2026)->sole()->used_days)->toBe(0);
});

test('semua halaman P4 dapat dirender role berwenang', function () {
    $data = acceptanceFixtures();
    $leave = acceptanceSubmit($data);

    $this->actingAs($data['staff'])->get(route('leaves.index'))->assertOk();
    $this->actingAs($data['staff'])->get(route('leaves.create'))->assertOk();
    $this->actingAs($data['staff'])->get(route('leaves.show', $leave))->assertOk();
    $this->actingAs($data['ops'])->get(route('leaves.show', $leave))->assertOk();
    $this->actingAs($data['ops'])->get(route('leaves.balance'))->assertOk();
    $this->actingAs($data['ops'])->get(route('leaves.report'))->assertOk();
    $this->actingAs($data['admin'])->get(route('leaves.report'))->assertOk();
    $this->actingAs($data['admin'])->get(route('leaves.show', $leave))->assertOk();
});

test('sidebar cuti memakai route nyata dan menyesuaikan role', function () {
    $data = acceptanceFixtures();

    $this->actingAs($data['staff'])->get(route('staff.dashboard'))
        ->assertOk()
        ->assertSee(route('leaves.index'), false)
        ->assertDontSee('href="#"', false);

    $this->actingAs($data['ops'])->get(route('manager.dashboard'))
        ->assertOk()
        ->assertSee(route('leaves.index'), false)
        ->assertSee(route('leaves.report'), false)
        ->assertDontSee('href="#"', false);

    $this->actingAs($data['admin'])->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(route('leaves.report'), false)
        ->assertDontSee('href="'.route('leaves.index').'"', false)
        ->assertDontSee('href="#"', false);
});
