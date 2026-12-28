<?php

use App\Enums\AttachmentKind;
use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Branch;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function approvalUser(array $attributes = []): User
{
    $branch = Branch::factory()->create();

    return User::factory()->create(array_merge([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_active' => true,
    ], $attributes));
}

function pendingLeave(User $user, string $type = 'cuti', int $days = 2): LeaveRequest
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

function approvalBalance(User $user, int $quota = 12, int $used = 0): LeaveBalance
{
    return LeaveBalance::create([
        'user_id' => $user->id,
        'year' => 2026,
        'quota_days' => $quota,
        'used_days' => $used,
    ]);
}

function approver(string $role, ?string $division = null): User
{
    return User::factory()->create([
        'role' => $role,
        'division' => $division,
        'is_active' => true,
    ]);
}

test('admin dapat menyetujui cuti dan memotong saldo', function () {
    $employee = approvalUser();
    $balance = approvalBalance($employee);
    $admin = approver('admin');
    $leave = pendingLeave($employee, 'cuti', 2);

    $this->actingAs($admin)
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    expect($leave->fresh()->status->value)->toBe('disetujui')
        ->and($leave->fresh()->decided_by)->toBe($admin->id)
        ->and($leave->fresh()->decided_at)->not->toBeNull()
        ->and($balance->fresh()->used_days)->toBe(2);
});

test('manager operasional dapat menyetujui izin', function () {
    $employee = approvalUser();
    $balance = approvalBalance($employee);
    $manager = approver('manager', 'operasional');
    $leave = pendingLeave($employee, 'izin', 1);

    $this->actingAs($manager)
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    expect($leave->fresh()->status->value)->toBe('disetujui')
        ->and($balance->fresh()->used_days)->toBe(1);
});

test('manager keuangan dan staf tidak dapat memutuskan', function () {
    $employee = approvalUser();
    $leave = pendingLeave($employee);

    $this->actingAs(approver('manager', 'keuangan'))
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertForbidden();

    $this->actingAs(approvalUser())
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertForbidden();
});

test('penolakan wajib memiliki catatan minimal sepuluh karakter', function () {
    $employee = approvalUser();
    $leave = pendingLeave($employee);
    $admin = approver('admin');

    $this->actingAs($admin)
        ->post(route('leaves.decide', $leave), ['decision' => 'ditolak', 'decision_note' => 'kurang'])
        ->assertSessionHasErrors('decision_note');

    $this->actingAs($admin)
        ->post(route('leaves.decide', $leave), ['decision' => 'ditolak', 'decision_note' => 'Dokumen belum lengkap'])
        ->assertRedirect(route('leaves.show', $leave));

    expect($leave->fresh()->status->value)->toBe('ditolak')
        ->and($leave->fresh()->decision_note)->toBe('Dokumen belum lengkap')
        ->and(LeaveBalance::query()->where('user_id', $employee->id)->sole()->used_days)->toBe(0);
});

test('keputusan pertama menang dan keputusan kedua ditolak', function () {
    $employee = approvalUser();
    approvalBalance($employee);
    $leave = pendingLeave($employee);
    $admin = approver('admin');

    $this->actingAs($admin)
        ->post(route('leaves.decide', $leave), ['decision' => 'ditolak', 'decision_note' => 'Tidak sesuai kebutuhan'])
        ->assertRedirect(route('leaves.show', $leave));

    $this->actingAs($admin)
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertStatus(422);

    expect($leave->fresh()->status->value)->toBe('ditolak');
});

test('sakit dengan surat dokter tidak memotong saldo', function () {
    Storage::fake('local');
    $employee = approvalUser();
    $balance = approvalBalance($employee);
    $leave = pendingLeave($employee, 'sakit', 2);
    $attachment = Attachment::create([
        'user_id' => $employee->id,
        'attachable_type' => LeaveRequest::class,
        'attachable_id' => $leave->id,
        'kind' => AttachmentKind::SuratDokter,
        'disk' => 'local',
        'path' => 'private/letter.jpg',
        'original_name' => 'letter.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 100,
    ]);

    $this->actingAs(approver('admin'))
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    expect($attachment->exists)->toBeTrue()
        ->and($balance->fresh()->used_days)->toBe(0);
});

test('sakit tanpa surat mengikuti setting dan wajib catatan', function () {
    Setting::updateOrCreate(['key' => 'sick_without_letter_cuts_balance'], ['value' => '1', 'group' => 'bool']);
    $employee = approvalUser();
    $balance = approvalBalance($employee);
    $leave = pendingLeave($employee, 'sakit', 2);
    $admin = approver('admin');

    $this->actingAs($admin)
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertSessionHasErrors('decision_note');

    $this->actingAs($admin)
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui', 'decision_note' => 'Tetap dipotong sesuai kebijakan'])
        ->assertRedirect(route('leaves.show', $leave));

    expect($balance->fresh()->used_days)->toBe(2);
});

test('persetujuan menyimpan flag over balance', function () {
    $employee = approvalUser();
    $balance = approvalBalance($employee, 1, 1);
    $leave = pendingLeave($employee, 'cuti', 2);

    $this->actingAs(approver('admin'))
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    expect($leave->fresh()->is_beyond_balance)->toBeTrue()
        ->and($balance->fresh()->used_days)->toBe(3);
});

test('sakit tanpa surat tidak memotong saldo saat kebijakan false', function () {
    Setting::updateOrCreate(['key' => 'sick_without_letter_cuts_balance'], ['value' => '0', 'group' => 'bool']);
    $employee = approvalUser();
    $balance = approvalBalance($employee);
    $leave = pendingLeave($employee, 'sakit', 2);

    $this->actingAs(approver('admin'))
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    expect($balance->fresh()->used_days)->toBe(0);
});

test('detail pengajuan dapat dibuka approver dan pengaju', function () {
    $employee = approvalUser();
    $leave = pendingLeave($employee);

    $this->actingAs($employee)->get(route('leaves.show', $leave))->assertOk()->assertSee('Sisa kuota sebelum', false)->assertSee('Sisa kuota sesudah', false);
    $this->actingAs(approver('admin'))->get(route('leaves.show', $leave))->assertOk();
});

test('sakit tanpa surat memakai default kebijakan dan tercatat di activity log', function () {
    $employee = approvalUser();
    $balance = approvalBalance($employee);
    $leave = pendingLeave($employee, 'sakit', 2);

    $this->actingAs(approver('admin'))
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertSessionHasErrors('decision_note');

    expect($balance->fresh()->used_days)->toBe(0);

    $this->actingAs(approver('admin'))
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui', 'decision_note' => 'Sakit tanpa surat memotong saldo.'])
        ->assertRedirect(route('leaves.show', $leave));

    expect($balance->fresh()->used_days)->toBe(2)
        ->and(ActivityLog::query()->where('subject_type', LeaveRequest::class)->where('subject_id', $leave->id)->exists())->toBeTrue();
});

test('persetujuan dalam kuota tidak menandai over balance', function () {
    $employee = approvalUser();
    $balance = approvalBalance($employee, 2, 0);
    $leave = pendingLeave($employee, 'cuti', 2);

    $this->actingAs(approver('admin'))
        ->post(route('leaves.decide', $leave), ['decision' => 'disetujui'])
        ->assertRedirect(route('leaves.show', $leave));

    expect($leave->fresh()->is_beyond_balance)->toBeFalse()
        ->and($balance->fresh()->used_days)->toBe(2);
});
