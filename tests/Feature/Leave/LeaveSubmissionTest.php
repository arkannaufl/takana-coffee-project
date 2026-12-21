<?php

use App\Enums\AttachmentKind;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function submissionUser(array $attributes = []): User
{
    $branch = Branch::factory()->create();

    return User::factory()->create(array_merge([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_active' => true,
    ], $attributes));
}

function leaveSubmissionPayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'cuti',
        'start_date' => '2026-12-22',
        'end_date' => '2026-12-23',
        'reason' => 'Keperluan keluarga penting',
    ], $overrides);
}

test('staf dapat mengajukan cuti, izin, dan sakit', function (string $type) {
    $user = submissionUser();

    $response = $this->actingAs($user)->post(route('leaves.store'), leaveSubmissionPayload([
        'type' => $type,
    ]));

    $response->assertRedirect(route('leaves.index'));
    $leave = LeaveRequest::query()->sole();

    expect($leave->user_id)->toBe($user->id)
        ->and($leave->type)->toBe(LeaveType::from($type))
        ->and($leave->status)->toBe(LeaveStatus::Menunggu)
        ->and($leave->days_count)->toBe(2);
})->with(['cuti', 'izin', 'sakit']);

test('manager aktif dapat mengajukan cuti', function () {
    $user = submissionUser(['role' => 'manager', 'branch_id' => null]);

    $this->actingAs($user)
        ->post(route('leaves.store'), leaveSubmissionPayload())
        ->assertRedirect(route('leaves.index'));

    expect(LeaveRequest::query()->where('user_id', $user->id)->exists())->toBeTrue();
});

test('rentang tanggal menghitung hari kalender dan menolak tanggal terbalik', function () {
    $user = submissionUser();

    $this->actingAs($user)
        ->post(route('leaves.store'), leaveSubmissionPayload([
            'start_date' => '2026-12-25',
            'end_date' => '2026-12-24',
        ]))
        ->assertSessionHasErrors('end_date');

    expect(LeaveRequest::query()->count())->toBe(0);
});

test('rentang lintas tahun ditolak agar saldo tidak tercampur', function () {
    $user = submissionUser();

    $this->actingAs($user)->post(route('leaves.store'), leaveSubmissionPayload([
        'start_date' => '2026-12-30',
        'end_date' => '2027-01-02',
    ]))->assertSessionHasErrors('end_date');

    expect(LeaveRequest::query()->count())->toBe(0);
});

test('file surat dokter invalid ditolak dan file pada cuti ditolak', function () {
    Storage::fake('local');
    $user = submissionUser();

    $this->actingAs($user)
        ->post(route('leaves.store'), leaveSubmissionPayload([
            'doctor_letter' => UploadedFile::fake()->create('letter.pdf', 100, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('doctor_letter');

    $this->actingAs($user)
        ->post(route('leaves.store'), leaveSubmissionPayload([
            'doctor_letter' => UploadedFile::fake()->image('letter.jpg'),
        ]))
        ->assertSessionHasErrors('doctor_letter');

    expect(LeaveRequest::query()->count())->toBe(0);
});

test('surat dokter sakit tersimpan privat sebagai attachment', function () {
    Storage::fake('local');
    $user = submissionUser();

    $this->actingAs($user)
        ->post(route('leaves.store'), leaveSubmissionPayload([
            'type' => 'sakit',
            'doctor_letter' => UploadedFile::fake()->image('letter.jpg'),
        ]))
        ->assertRedirect(route('leaves.index'));

    $leave = LeaveRequest::query()->sole();
    $attachment = $leave->attachment;

    expect($attachment->kind)->toBe(AttachmentKind::SuratDokter)
        ->and($attachment->path)->not->toStartWith('public/');

    Storage::disk('local')->assertExists($attachment->path);
});

test('user lain tidak dapat membatalkan pengajuan', function () {
    $owner = submissionUser();
    $other = submissionUser();

    $this->actingAs($owner)
        ->post(route('leaves.store'), leaveSubmissionPayload())
        ->assertRedirect(route('leaves.index'));

    $leave = LeaveRequest::query()->sole();

    $this->actingAs($other)
        ->delete(route('leaves.cancel', $leave))
        ->assertForbidden();

    expect($leave->fresh()->status)->toBe(LeaveStatus::Menunggu);
});

test('user aktif dapat melihat form dan daftar pengajuan', function () {
    $user = submissionUser();

    $this->actingAs($user)->get(route('leaves.index'))->assertOk();
    $this->actingAs($user)->get(route('leaves.create'))->assertOk();
});

test('role di luar manager dan staf ditolak dari route cuti', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)->get(route('leaves.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('leaves.create'))->assertForbidden();
});

test('daftar pengajuan memakai signed URL untuk surat dokter', function () {
    Storage::fake('local');
    $user = submissionUser();

    $this->actingAs($user)
        ->post(route('leaves.store'), leaveSubmissionPayload([
            'type' => 'sakit',
            'doctor_letter' => UploadedFile::fake()->image('letter.jpg'),
        ]))
        ->assertRedirect(route('leaves.index'));

    $this->actingAs($user)
        ->get(route('leaves.index'))
        ->assertOk()
        ->assertSee('/files/'.LeaveRequest::query()->sole()->attachment->id, false)
        ->assertSee('signature=', false);
});
