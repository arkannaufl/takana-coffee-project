<?php

use App\Models\Branch;
use App\Models\EmployeeEvaluation;
use App\Models\Setting;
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

function recapBranch(string $name): Branch
{
    return Branch::factory()->create(['name' => $name]);
}

function recapLeader(Branch $branch): User
{
    return User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => true,
        'staff_menus' => ['penilaian_karyawan'],
        'is_active' => true,
    ]);
}

function recapRow(User $leader, User $subject, string $period, float $total, array $scores = []): EmployeeEvaluation
{
    return EmployeeEvaluation::create([
        'evaluator_id' => $leader->id,
        'subject_id' => $subject->id,
        'period' => $period,
        'scores' => $scores === [] ? [
            'Kedisiplinan' => (int) $total,
            'Kualitas Kerja' => (int) $total,
            'Kerja Sama' => (int) $total,
            'Inisiatif' => (int) $total,
            'Kehadiran' => (int) $total,
        ] : $scores,
        'total_score' => $total,
    ]);
}

test('admin melihat rekap semua cabang dan periode', function () {
    $branchA = recapBranch('Cabang A');
    $branchB = recapBranch('Cabang B');
    $leaderA = recapLeader($branchA);
    $leaderB = recapLeader($branchB);
    $stafA = User::factory()->create(['role' => 'staf', 'branch_id' => $branchA->id, 'name' => 'Staf Alfa', 'is_active' => true]);
    $stafB = User::factory()->create(['role' => 'staf', 'branch_id' => $branchB->id, 'name' => 'Staf Beta', 'is_active' => true]);

    recapRow($leaderA, $stafA, '2026-12', 4.0);
    recapRow($leaderB, $stafB, '2026-11', 5.0);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->get('/evaluations')
        ->assertOk()
        ->assertSee('Staf Alfa')
        ->assertSee('Staf Beta')
        ->assertSee('Rekap Penilaian Karyawan')
        ->assertSee('Hanya admin dan manager operasional');
});

test('manager operasional boleh membuka rekap, role lain ditolak', function () {
    $branch = recapBranch('Cabang A');
    $leader = recapLeader($branch);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    recapRow($leader, $staf, '2026-12', 4.0);

    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $compro = User::factory()->create(['role' => 'admin_compro', 'is_active' => true]);

    $this->actingAs($ops)->get('/evaluations')->assertOk();
    $this->actingAs($finance)->get('/evaluations')->assertForbidden();
    $this->actingAs($purchasing)->get('/evaluations')->assertForbidden();
    $this->actingAs($compro)->get('/evaluations')->assertForbidden();
    $this->actingAs($leader)->get('/evaluations')->assertForbidden();
});

test('filter periode cabang dan nama bekerja di server', function () {
    $branchA = recapBranch('Cabang A');
    $branchB = recapBranch('Cabang B');
    $leaderA = recapLeader($branchA);
    $leaderB = recapLeader($branchB);

    $desA = User::factory()->create(['role' => 'staf', 'branch_id' => $branchA->id, 'name' => 'Staf Desember', 'is_active' => true]);
    $novA = User::factory()->create(['role' => 'staf', 'branch_id' => $branchA->id, 'name' => 'Staf November', 'is_active' => true]);
    $desB = User::factory()->create(['role' => 'staf', 'branch_id' => $branchB->id, 'name' => 'Staf Cabang B', 'is_active' => true]);

    recapRow($leaderA, $desA, '2026-12', 4.0);
    recapRow($leaderA, $novA, '2026-11', 3.0);
    recapRow($leaderB, $desB, '2026-12', 5.0);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    // Isi tabel diuji lewat viewData karena dropdown filter memuat semua nama staf.
    $periode = $this->actingAs($admin)->get('/evaluations?period=2026-11')->assertOk();
    expect($periode->viewData('rows')->pluck('subject.name')->all())->toBe(['Staf November']);

    $cabang = $this->actingAs($admin)->get('/evaluations?branch_id='.$branchA->id)->assertOk();
    expect($cabang->viewData('rows')->pluck('subject.name')->all())->toBe(['Staf Desember', 'Staf November']);

    $nama = $this->actingAs($admin)->get('/evaluations?user_id='.$desB->id)->assertOk();
    expect($nama->viewData('rows')->pluck('subject.name')->all())->toBe(['Staf Cabang B']);
});

test('kolom kriteria mengikuti setting aktif', function () {
    Setting::put('evaluation_criteria', ['Keramahan', 'Kecepatan', 'Ketelitian']);

    $branch = recapBranch('Cabang A');
    $leader = recapLeader($branch);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    recapRow($leader, $staf, '2026-12', 4.0, ['Keramahan' => 4, 'Kecepatan' => 4, 'Ketelitian' => 4]);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)->get('/evaluations')
        ->assertOk()
        ->assertSee('Keramahan')
        ->assertSee('Kecepatan')
        ->assertSee('Ketelitian');
});

test('rekap tidak menampilkan tombol isi penilaian', function () {
    $branch = recapBranch('Cabang A');
    $leader = recapLeader($branch);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    recapRow($leader, $staf, '2026-12', 4.0);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)->get('/evaluations')
        ->assertOk()
        ->assertDontSee('Isi Penilaian')
        ->assertDontSee(route('staff.evaluations.create'), false);
});

test('ringkasan rata-rata sama dengan rata-rata baris di halaman', function () {
    $branch = recapBranch('Cabang A');
    $leader = recapLeader($branch);

    $satu = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $dua = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    recapRow($leader, $satu, '2026-12', 4.0);
    recapRow($leader, $dua, '2026-12', 5.0);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $response = $this->actingAs($admin)->get('/evaluations')->assertOk();

    $summary = $response->viewData('summary');

    expect($summary['count'])->toBe(2)
        ->and($summary['average'])->toBe(4.5);
});
