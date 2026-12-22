<?php

use App\Models\Branch;
use App\Models\EmployeeEvaluation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-15 09:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function expBranch(string $name): Branch
{
    return Branch::factory()->create(['name' => $name]);
}

function expLeader(Branch $branch, string $name): User
{
    return User::factory()->create([
        'name' => $name,
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => true,
        'staff_menus' => ['penilaian_karyawan'],
        'is_active' => true,
    ]);
}

function expRow(User $leader, User $subject, string $period, float $total, ?string $note = null): EmployeeEvaluation
{
    return EmployeeEvaluation::create([
        'evaluator_id' => $leader->id,
        'subject_id' => $subject->id,
        'period' => $period,
        'scores' => [
            'Kedisiplinan' => (int) $total,
            'Kualitas Kerja' => (int) $total,
            'Kerja Sama' => (int) $total,
            'Inisiatif' => (int) $total,
            'Kehadiran' => (int) $total,
        ],
        'total_score' => $total,
        'note' => $note,
    ]);
}

function expAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function expOps(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
}

test('export rekap memuat header periode sampai catatan', function () {
    $branch = expBranch('Cabang Ekspor');
    $leader = expLeader($branch, 'Leader Ekspor');
    $staf = User::factory()->create(['name' => 'Staf Ekspor', 'role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    expRow($leader, $staf, '2026-12', 4.0, 'Catatan uji');

    $response = $this->actingAs(expAdmin())->get(route('exports.download', ['subject' => 'evaluations']));

    $response->assertOk();

    $rows = readXlsxRows($response);

    expect($rows[0])->toBe([
        'Periode',
        'Cabang',
        'Karyawan',
        'Penilai',
        'Kedisiplinan',
        'Kualitas Kerja',
        'Kerja Sama',
        'Inisiatif',
        'Kehadiran',
        'Rata-rata',
        'Catatan',
    ])
        // 1 header + 1 baris data
        ->and($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('2026-12')
        ->and($rows[1][1])->toBe('Cabang Ekspor')
        ->and($rows[1][2])->toBe('Staf Ekspor')
        ->and($rows[1][3])->toBe('Leader Ekspor')
        ->and((int) $rows[1][4])->toBe(4)
        // kolom Rata-rata = total_score baris
        ->and((float) $rows[1][9])->toBe(4.0)
        ->and($rows[1][10])->toBe('Catatan uji');
});

test('filter periode dan cabang mengubah isi file export', function () {
    $branchA = expBranch('Cabang Ekspor A');
    $branchB = expBranch('Cabang Ekspor B');
    $leaderA = expLeader($branchA, 'Leader A');
    $leaderB = expLeader($branchB, 'Leader B');
    $stafA = User::factory()->create(['name' => 'Staf A', 'role' => 'staf', 'branch_id' => $branchA->id, 'is_active' => true]);
    $stafB = User::factory()->create(['name' => 'Staf B', 'role' => 'staf', 'branch_id' => $branchB->id, 'is_active' => true]);

    expRow($leaderA, $stafA, '2026-11', 3.0);
    expRow($leaderA, $stafA, '2026-12', 5.0);
    expRow($leaderB, $stafB, '2026-12', 4.0);

    $olehPeriode = readXlsxRows($this->actingAs(expAdmin())->get(route('exports.download', [
        'subject' => 'evaluations',
        'period' => '2026-11',
    ]))->assertOk());

    expect($olehPeriode)->toHaveCount(2)
        ->and($olehPeriode[1][0])->toBe('2026-11')
        ->and($olehPeriode[1][2])->toBe('Staf A');

    $olehCabang = readXlsxRows($this->actingAs(expAdmin())->get(route('exports.download', [
        'subject' => 'evaluations',
        'branch_id' => $branchB->id,
    ]))->assertOk());

    expect($olehCabang)->toHaveCount(2)
        ->and($olehCabang[1][1])->toBe('Cabang Ekspor B')
        ->and($olehCabang[1][2])->toBe('Staf B');
});

test('manager operasional boleh ekspor, role lain ditolak', function () {
    $branch = expBranch('Cabang Wewenang');
    $leader = expLeader($branch, 'Leader Wewenang');
    $staf = User::factory()->create(['name' => 'Staf Wewenang', 'role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    expRow($leader, $staf, '2026-12', 4.0);

    $this->actingAs(expOps())->get(route('exports.download', ['subject' => 'evaluations']))->assertOk();
    $this->actingAs(expAdmin())->get(route('exports.download', ['subject' => 'evaluations']))->assertOk();

    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $compro = User::factory()->create(['role' => 'admin_compro', 'is_active' => true]);

    $this->actingAs($keuangan)->get(route('exports.download', ['subject' => 'evaluations']))->assertForbidden();
    $this->actingAs($purchasing)->get(route('exports.download', ['subject' => 'evaluations']))->assertForbidden();
    $this->actingAs($compro)->get(route('exports.download', ['subject' => 'evaluations']))->assertForbidden();
    $this->actingAs($leader)->get(route('exports.download', ['subject' => 'evaluations']))->assertForbidden();
});

test('tombol export hanya dirender untuk admin dan manager operasional', function () {
    $branch = expBranch('Cabang Tombol');
    $leader = expLeader($branch, 'Leader Tombol');
    $staf = User::factory()->create(['name' => 'Staf Tombol', 'role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    expRow($leader, $staf, '2026-12', 4.0);

    $admin = $this->actingAs(expAdmin())->get(route('evaluations.index'))->assertOk();
    expect($admin->getContent())->toContain(route('exports.download', ['subject' => 'evaluations']));

    // Manager keuangan tidak punya akses halaman rekap; halaman export pun 403.
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $this->actingAs($keuangan)->get(route('evaluations.index'))->assertForbidden();
    $this->actingAs($keuangan)->get(route('exports.download', ['subject' => 'evaluations']))->assertForbidden();
});
