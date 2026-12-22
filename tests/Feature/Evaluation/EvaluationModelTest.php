<?php

use App\Models\Branch;
use App\Models\EmployeeEvaluation;
use App\Models\Setting;
use App\Models\User;
use App\Support\EvaluationQuery;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-15 09:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function evalBranch(string $name = 'Cabang Uji'): Branch
{
    return Branch::factory()->create(['name' => $name]);
}

function evalUser(string $role, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role' => $role,
        'is_active' => true,
    ], $attributes));
}

test('kriteria memakai lima aspek bawaan saat setting belum diisi', function () {
    expect(EvaluationQuery::criteria())->toBe([
        'Kedisiplinan',
        'Kualitas Kerja',
        'Kerja Sama',
        'Inisiatif',
        'Kehadiran',
    ]);
});

test('kriteria mengikuti setting dan dibersihkan dari spasi serta duplikat', function () {
    Setting::put('evaluation_criteria', ['  Keramahan ', 'Kecepatan', 'Keramahan', '', 'Ketelitian']);

    expect(EvaluationQuery::criteria())->toBe(['Keramahan', 'Kecepatan', 'Ketelitian']);
});

test('periode menolak format salah dan bulan masa depan', function () {
    expect(EvaluationQuery::period('2026-06'))->toBe('2026-06')
        ->and(EvaluationQuery::period('2026-13'))->toBe('2026-12')
        ->and(EvaluationQuery::period('abc'))->toBe('2026-12')
        ->and(EvaluationQuery::period('2027-01'))->toBe('2026-12')
        ->and(EvaluationQuery::period(null))->toBe('2026-12');
});

test('periode tersedia berisi dua belas bulan terakhir urut menurun', function () {
    $periods = EvaluationQuery::periods();

    expect($periods)->toHaveCount(12)
        ->and($periods[0])->toBe('2026-12')
        ->and($periods[11])->toBe('2026-01');
});

test('label periode dan rata-rata skor', function () {
    $evaluation = new EmployeeEvaluation(['period' => '2026-06']);

    expect($evaluation->periodLabel())->toBe('Jun 2026')
        ->and(EmployeeEvaluation::averageFor([4, 5, 3]))->toBe(4.0)
        ->and(EmployeeEvaluation::averageFor([]))->toBe(0.0)
        ->and(EmployeeEvaluation::averageFor([5, 5, 4]))->toBe(4.67);
});

test('kombinasi evaluator subjek dan periode unik', function () {
    $branch = evalBranch();
    $leader = evalUser('staf', ['branch_id' => $branch->id, 'is_leader' => true]);
    $subject = evalUser('staf', ['branch_id' => $branch->id]);

    $attributes = [
        'evaluator_id' => $leader->id,
        'subject_id' => $subject->id,
        'period' => '2026-12',
        'scores' => ['Kedisiplinan' => 4],
        'total_score' => 4.0,
    ];

    EmployeeEvaluation::create($attributes);

    expect(fn () => EmployeeEvaluation::create($attributes))->toThrow(QueryException::class);
});

test('subjek penilaian hanya staf aktif di cabang leader yang belum dinilai', function () {
    $branchA = evalBranch('Cabang A');
    $branchB = evalBranch('Cabang B');

    $leader = evalUser('staf', ['branch_id' => $branchA->id, 'is_leader' => true]);
    $sudahDinilai = evalUser('staf', ['branch_id' => $branchA->id, 'name' => 'Staf Sudah']);
    $belumDinilai = evalUser('staf', ['branch_id' => $branchA->id, 'name' => 'Staf Belum']);
    $nonaktif = evalUser('staf', ['branch_id' => $branchA->id, 'name' => 'Staf Nonaktif', 'is_active' => false]);
    evalUser('staf', ['branch_id' => $branchB->id, 'name' => 'Staf Cabang B']);
    $manager = evalUser('manager', ['division' => 'operasional', 'name' => 'Manager Ops']);

    EmployeeEvaluation::create([
        'evaluator_id' => $leader->id,
        'subject_id' => $sudahDinilai->id,
        'period' => '2026-12',
        'scores' => ['Kedisiplinan' => 5],
        'total_score' => 5.0,
    ]);

    $subjects = EvaluationQuery::subjectsFor($leader, '2026-12');

    expect($subjects->pluck('name')->all())->toBe(['Staf Belum', 'Staf Sudah'])
        ->and($subjects->firstWhere('id', $sudahDinilai->id)->evaluated)->toBeTrue()
        ->and($subjects->firstWhere('id', $belumDinilai->id)->evaluated)->toBeFalse()
        ->and($subjects->pluck('id')->all())->not->toContain($leader->id)
        ->and($subjects->pluck('id')->all())->not->toContain($manager->id)
        ->and($subjects->pluck('id')->all())->not->toContain($nonaktif->id);
});
