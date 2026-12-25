<?php

use App\Models\Branch;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function leaveUiFixtures(): array
{
    $branch = Branch::factory()->create(['name' => 'Cabang Cuti', 'is_active' => true]);
    $other = Branch::factory()->create(['name' => 'Cabang Lain Cuti', 'is_active' => true]);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $branch->id]);
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);
    $staffOther = User::factory()->create(['role' => 'staf', 'branch_id' => $other->id]);

    foreach ([$staff, $staffOther] as $user) {
        LeaveBalance::create([
            'user_id' => $user->id,
            'year' => (int) today()->year,
            'quota_days' => 12,
            'used_days' => 2,
        ]);
    }

    $cuti = LeaveRequest::create([
        'user_id' => $staff->id,
        'type' => 'cuti',
        'start_date' => today()->addDays(3)->toDateString(),
        'end_date' => today()->addDays(4)->toDateString(),
        'days_count' => 2,
        'reason' => 'Acara keluarga',
        'status' => 'menunggu',
    ]);

    $sakit = LeaveRequest::create([
        'user_id' => $staffOther->id,
        'type' => 'sakit',
        'start_date' => today()->addDays(6)->toDateString(),
        'end_date' => today()->addDays(6)->toDateString(),
        'days_count' => 1,
        'reason' => 'Demam',
        'status' => 'menunggu',
    ]);

    return compact('branch', 'other', 'ops', 'staff', 'staffOther', 'cuti', 'sakit');
}

it('menampilkan kartu saldo dan tabel pengajuan pada halaman cuti', function () {
    $data = leaveUiFixtures();

    $html = $this->actingAs($data['staff'])->get(route('leaves.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="leave-balance"')
        ->toMatch('/data-card="leave-balance"[^>]*>.*?10 hari/s')
        ->toContain('data-leave-table')
        ->toContain('Acara keluarga')
        ->toContain('data-badge="menunggu"')
        ->toContain(route('leaves.cancel', $data['cuti']));
});

it('modal pengajuan memakai satu kolom dengan area unggah surat dokter', function () {
    $data = leaveUiFixtures();

    $html = $this->actingAs($data['staff'])->get(route('leaves.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-dropzone="doctor-letter"')
        ->toContain('name="doctor_letter"')
        ->not->toContain('sm:grid-cols-2');
});

it('menampilkan ringkasan periode dan saldo sebelum sesudah pada detail', function () {
    $data = leaveUiFixtures();

    $html = $this->actingAs($data['ops'])->get(route('leaves.show', $data['cuti']))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="leave-period"')
        ->toContain('data-card="leave-balance-delta"')
        ->toContain('data-decision-panel')
        ->toContain('name="decision"');
});

it('menyembunyikan panel keputusan dari staf pada halaman detail', function () {
    $data = leaveUiFixtures();

    $html = $this->actingAs($data['staff'])->get(route('leaves.show', $data['cuti']))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="leave-period"')
        ->not->toContain('data-decision-panel');
});

it('menyaring antrean persetujuan berdasarkan jenis dan cabang', function () {
    $data = leaveUiFixtures();

    $html = $this->actingAs($data['ops'])->get(route('leaves.approvals'))->assertOk()->getContent();
    expect($html)
        ->toContain('data-filter="leave-queue"')
        ->toContain('Acara keluarga')
        ->toContain('Demam');

    $filtered = $this->actingAs($data['ops'])
        ->get(route('leaves.approvals', ['type' => 'cuti', 'branch_id' => $data['branch']->id]))
        ->assertOk()
        ->getContent();

    expect($filtered)->toContain('Acara keluarga')->not->toContain('Demam');
});

it('menolak staf membuka antrean persetujuan', function () {
    $data = leaveUiFixtures();

    $this->actingAs($data['staff'])->get(route('leaves.approvals'))->assertForbidden();
});

it('menampilkan kartu kuota terpakai dan sisa pada halaman saldo cuti', function () {
    $data = leaveUiFixtures();

    $html = $this->actingAs($data['ops'])->get(route('leaves.balance', $data['staff']))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="leave-quota"')
        ->toContain('data-card="leave-used"')
        ->toContain('data-card="leave-remaining"')
        ->toContain('10 hari');
});
