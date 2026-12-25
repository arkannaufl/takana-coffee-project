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

function formBranch(string $name): Branch
{
    return Branch::factory()->create(['name' => $name]);
}

function formLeader(Branch $branch, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => true,
        'staff_menus' => ['penilaian_karyawan'],
        'is_active' => true,
    ], $attributes));
}

function formScores(int $nilai = 4): array
{
    return [
        'Kedisiplinan' => $nilai,
        'Kualitas Kerja' => $nilai,
        'Kerja Sama' => $nilai,
        'Inisiatif' => $nilai,
        'Kehadiran' => $nilai,
    ];
}

test('leader melihat daftar penilaian yang ia tulis saja', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'name' => 'Budi Staf', 'is_active' => true]);

    EmployeeEvaluation::create([
        'evaluator_id' => $leader->id,
        'subject_id' => $subject->id,
        'period' => '2026-12',
        'scores' => formScores(),
        'total_score' => 4.0,
    ]);

    $this->actingAs($leader)
        ->get('/staff/evaluations')
        ->assertOk()
        ->assertSee('Budi Staf')
        ->assertSee('Penilaian Karyawan');
});

test('modal isi memuat kriteria aktif dan hanya staf cabang sendiri', function () {
    $branchA = formBranch('Cabang A');
    $branchB = formBranch('Cabang B');
    $leader = formLeader($branchA, ['name' => 'Leader Andi']);
    User::factory()->create(['role' => 'staf', 'branch_id' => $branchA->id, 'name' => 'Staf Sekantor', 'is_active' => true]);
    User::factory()->create(['role' => 'staf', 'branch_id' => $branchB->id, 'name' => 'Staf Seberang', 'is_active' => true]);
    User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'name' => 'Manager Ops', 'is_active' => true]);

    $response = $this->actingAs($leader)->get('/staff/evaluations')->assertOk();

    $response->assertSee('Staf Sekantor')
        ->assertSee('Kedisiplinan')
        ->assertSee('Kehadiran');

    // Daftar subjek tidak memuat leader sendiri, manager, atau staf cabang lain.
    expect($response->viewData('subjects')->pluck('name')->all())->toBe(['Staf Sekantor']);
});

test('leader menyimpan penilaian dan rata-rata dihitung sistem', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    $response = $this->actingAs($leader)->post('/staff/evaluations', [
        'subject_id' => $subject->id,
        'period' => '2026-12',
        'scores' => ['Kedisiplinan' => 4, 'Kualitas Kerja' => 5, 'Kerja Sama' => 4, 'Inisiatif' => 5, 'Kehadiran' => 4],
        'note' => 'Konsisten.',
    ]);

    $evaluation = EmployeeEvaluation::sole();

    expect($evaluation->total_score)->toBe(4.4)
        ->and($evaluation->evaluator_id)->toBe($leader->id)
        ->and($evaluation->note)->toBe('Konsisten.');

    $response->assertRedirect(route('staff.evaluations.show', $evaluation));

    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => EmployeeEvaluation::class,
        'subject_id' => $evaluation->id,
        'action' => 'create',
    ]);
});

test('menyimpan ulang subjek dan periode sama memperbarui baris yang ada', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    $payload = [
        'subject_id' => $subject->id,
        'period' => '2026-12',
        'scores' => formScores(3),
    ];

    $this->actingAs($leader)->post('/staff/evaluations', $payload);
    $this->actingAs($leader)->post('/staff/evaluations', array_merge($payload, ['scores' => formScores(5)]));

    expect(EmployeeEvaluation::count())->toBe(1)
        ->and(EmployeeEvaluation::sole()->total_score)->toBe(5.0);
});

test('leader memperbaiki skor tanpa bisa mengubah subjek dan periode', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $lain = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    $evaluation = EmployeeEvaluation::create([
        'evaluator_id' => $leader->id,
        'subject_id' => $subject->id,
        'period' => '2026-12',
        'scores' => formScores(3),
        'total_score' => 3.0,
    ]);

    $this->actingAs($leader)->get(route('staff.evaluations.show', $evaluation))->assertOk()
        ->assertSee('data-modal="perbaiki-nilai-modal"', false);

    $this->actingAs($leader)->put(route('staff.evaluations.update', $evaluation), [
        'subject_id' => $lain->id,
        'period' => '2026-11',
        'scores' => formScores(5),
        'note' => 'Revisi.',
    ])->assertRedirect(route('staff.evaluations.show', $evaluation));

    $evaluation->refresh();

    expect($evaluation->subject_id)->toBe($subject->id)
        ->and($evaluation->period)->toBe('2026-12')
        ->and($evaluation->total_score)->toBe(5.0)
        ->and($evaluation->note)->toBe('Revisi.');
});

test('staf non-leader dan staf tanpa menu ditolak', function () {
    $branch = formBranch('Cabang A');
    $stafBiasa = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'staff_menus' => [], 'is_active' => true]);
    $leaderTanpaMenu = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => true,
        'staff_menus' => [],
        'is_active' => true,
    ]);

    $this->actingAs($stafBiasa)->get('/staff/evaluations')->assertForbidden();
    $this->actingAs($leaderTanpaMenu)->get('/staff/evaluations')->assertForbidden();
});

test('role di luar staf ditolak dari halaman pengisian tetapi admin dan manager ops boleh melihat detail', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    $evaluation = EmployeeEvaluation::create([
        'evaluator_id' => $leader->id,
        'subject_id' => $subject->id,
        'period' => '2026-12',
        'scores' => formScores(),
        'total_score' => 4.0,
    ]);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);

    foreach ([$finance, $purchasing] as $user) {
        $this->actingAs($user)->get('/staff/evaluations')->assertForbidden();
        $this->actingAs($user)->get(route('staff.evaluations.show', $evaluation))->assertForbidden();
    }

    $this->actingAs($admin)->get('/staff/evaluations')->assertForbidden();
    $this->actingAs($admin)->get(route('staff.evaluations.show', $evaluation))->assertOk();

    $this->actingAs($ops)->get('/staff/evaluations')->assertForbidden();
    $this->actingAs($ops)->get(route('staff.evaluations.show', $evaluation))->assertOk();
});

test('karyawan yang dinilai tidak bisa membuka penilaian dirinya', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);
    $leaderLain = formLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    $evaluation = EmployeeEvaluation::create([
        'evaluator_id' => $leader->id,
        'subject_id' => $subject->id,
        'period' => '2026-12',
        'scores' => formScores(),
        'total_score' => 4.0,
    ]);

    $this->actingAs($subject)->get(route('staff.evaluations.show', $evaluation))->assertForbidden();
    $this->actingAs($leaderLain)->get(route('staff.evaluations.show', $evaluation))->assertForbidden();
});

test('leader tidak bisa menilai staf cabang lain lewat request langsung', function () {
    $branchA = formBranch('Cabang A');
    $branchB = formBranch('Cabang B');
    $leader = formLeader($branchA);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branchB->id, 'is_active' => true]);

    $this->actingAs($leader)->post('/staff/evaluations', [
        'subject_id' => $subject->id,
        'period' => '2026-12',
        'scores' => formScores(),
    ])->assertForbidden();

    expect(EmployeeEvaluation::count())->toBe(0);
});

test('penilaian periode masa depan ditolak dari form', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    $this->actingAs($leader)->post('/staff/evaluations', [
        'subject_id' => $subject->id,
        'period' => '2027-01',
        'scores' => formScores(),
    ])->assertSessionHasErrors('period');

    expect(EmployeeEvaluation::count())->toBe(0);
});

test('daftar penilaian default ke bulan berjalan dan urut periode lalu nama', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);
    $budi = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'name' => 'Budi', 'is_active' => true]);
    $andi = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'name' => 'Andi', 'is_active' => true]);

    foreach ([[$andi, '2026-12'], [$budi, '2026-12'], [$budi, '2026-08']] as [$subject, $period]) {
        EmployeeEvaluation::create([
            'evaluator_id' => $leader->id,
            'subject_id' => $subject->id,
            'period' => $period,
            'scores' => formScores(),
            'total_score' => 4.0,
        ]);
    }

    // Tanpa filter: hanya bulan berjalan (2026-12), urut nama subjek.
    $default = $this->actingAs($leader)->get('/staff/evaluations')->assertOk();
    expect($default->viewData('evaluations')->pluck('subject.name')->all())->toBe(['Andi', 'Budi']);

    // Periode lampau bisa dipilih lewat filter.
    $lampau = $this->actingAs($leader)->get('/staff/evaluations?period=2026-08')->assertOk();
    expect($lampau->viewData('evaluations')->pluck('period')->all())->toBe(['2026-08']);
});

test('modal isi memuat ulang daftar staf saat periode diganti', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'name' => 'Staf Satu', 'is_active' => true]);

    EmployeeEvaluation::create([
        'evaluator_id' => $leader->id,
        'subject_id' => $subject->id,
        'period' => '2026-11',
        'scores' => formScores(),
        'total_score' => 4.0,
    ]);

    $november = $this->actingAs($leader)->get('/staff/evaluations?period=2026-11')->assertOk();
    expect($november->viewData('period'))->toBe('2026-11')
        ->and($november->viewData('subjects')->firstWhere('id', $subject->id)->evaluated)->toBeTrue();

    $desember = $this->actingAs($leader)->get('/staff/evaluations?period=2026-12')->assertOk();
    expect($desember->viewData('period'))->toBe('2026-12')
        ->and($desember->viewData('subjects')->firstWhere('id', $subject->id)->evaluated)->toBeFalse();
});

test('leader yang menunya dicabut tidak bisa membuka detail penilaiannya', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    $evaluation = EmployeeEvaluation::create([
        'evaluator_id' => $leader->id,
        'subject_id' => $subject->id,
        'period' => '2026-12',
        'scores' => formScores(),
        'total_score' => 4.0,
    ]);

    $this->actingAs($leader)->get(route('staff.evaluations.show', $evaluation))->assertOk();

    $leader->forceFill(['staff_menus' => []])->save();

    $this->actingAs($leader->fresh())->get(route('staff.evaluations.show', $evaluation))->assertForbidden();
});

test('subjek kosong ditolak validasi 422 bukan 403', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);

    $this->actingAs($leader)->post('/staff/evaluations', [
        'period' => '2026-12',
        'scores' => formScores(),
    ])->assertSessionHasErrors('subject_id');

    expect(EmployeeEvaluation::count())->toBe(0);
});

test('subjek tidak dikenal ditolak validasi bukan 403', function () {
    $branch = formBranch('Cabang A');
    $leader = formLeader($branch);

    $this->actingAs($leader)->post('/staff/evaluations', [
        'subject_id' => 999999,
        'period' => '2026-12',
        'scores' => formScores(),
    ])->assertSessionHasErrors('subject_id');

    expect(EmployeeEvaluation::count())->toBe(0);
});
