<?php

use App\Http\Requests\Staff\EvaluationRequest;
use App\Models\Branch;
use App\Models\EmployeeEvaluation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Validator;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-15 09:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function evalPolicyBranch(string $name): Branch
{
    return Branch::factory()->create(['name' => $name]);
}

function evalPolicyLeader(Branch $branch): User
{
    return User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => true,
        'staff_menus' => ['penilaian_karyawan'],
        'is_active' => true,
    ]);
}

function evalPolicyRow(User $leader, User $subject, string $period = '2026-12'): EmployeeEvaluation
{
    return EmployeeEvaluation::create([
        'evaluator_id' => $leader->id,
        'subject_id' => $subject->id,
        'period' => $period,
        'scores' => ['Kedisiplinan' => 4, 'Kualitas Kerja' => 5, 'Kerja Sama' => 4, 'Inisiatif' => 3, 'Kehadiran' => 5],
        'total_score' => 4.2,
    ]);
}

function evalPolicyScores(): array
{
    return [
        'Kedisiplinan' => 4,
        'Kualitas Kerja' => 5,
        'Kerja Sama' => 4,
        'Inisiatif' => 3,
        'Kehadiran' => 5,
    ];
}

test('gate viewAny dan report mengikuti matriks wewenang penilaian', function () {
    $branch = evalPolicyBranch('Cabang A');

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $leader = evalPolicyLeader($branch);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $leaderTanpaMenu = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => true,
        'staff_menus' => [],
        'is_active' => true,
    ]);
    $compro = User::factory()->create(['role' => 'admin_compro', 'is_active' => true]);

    expect(Gate::forUser($admin)->allows('evaluation.viewAny'))->toBeTrue()
        ->and(Gate::forUser($ops)->allows('evaluation.viewAny'))->toBeTrue()
        ->and(Gate::forUser($finance)->allows('evaluation.viewAny'))->toBeFalse()
        ->and(Gate::forUser($purchasing)->allows('evaluation.viewAny'))->toBeFalse()
        ->and(Gate::forUser($leader)->allows('evaluation.viewAny'))->toBeTrue()
        ->and(Gate::forUser($staf)->allows('evaluation.viewAny'))->toBeFalse()
        ->and(Gate::forUser($leaderTanpaMenu)->allows('evaluation.viewAny'))->toBeFalse()
        ->and(Gate::forUser($compro)->allows('evaluation.viewAny'))->toBeFalse();

    expect(Gate::forUser($admin)->allows('evaluation.report'))->toBeTrue()
        ->and(Gate::forUser($ops)->allows('evaluation.report'))->toBeTrue()
        ->and(Gate::forUser($finance)->allows('evaluation.report'))->toBeFalse()
        ->and(Gate::forUser($purchasing)->allows('evaluation.report'))->toBeFalse()
        ->and(Gate::forUser($leader)->allows('evaluation.report'))->toBeFalse()
        ->and(Gate::forUser($staf)->allows('evaluation.report'))->toBeFalse()
        ->and(Gate::forUser($compro)->allows('evaluation.report'))->toBeFalse();
});

test('gate create hanya untuk leader atas staf cabangnya', function () {
    $branchA = evalPolicyBranch('Cabang A');
    $branchB = evalPolicyBranch('Cabang B');

    $leader = evalPolicyLeader($branchA);
    $stafSendiri = User::factory()->create(['role' => 'staf', 'branch_id' => $branchA->id, 'is_active' => true]);
    $stafCabangLain = User::factory()->create(['role' => 'staf', 'branch_id' => $branchB->id, 'is_active' => true]);
    $stafNonaktif = User::factory()->create(['role' => 'staf', 'branch_id' => $branchA->id, 'is_active' => false]);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
    $stafBiasa = User::factory()->create(['role' => 'staf', 'branch_id' => $branchA->id, 'is_active' => true]);

    expect(Gate::forUser($leader)->allows('create', [EmployeeEvaluation::class, $stafSendiri]))->toBeTrue()
        ->and(Gate::forUser($leader)->allows('create', [EmployeeEvaluation::class, $leader]))->toBeFalse()
        ->and(Gate::forUser($leader)->allows('create', [EmployeeEvaluation::class, $stafCabangLain]))->toBeFalse()
        ->and(Gate::forUser($leader)->allows('create', [EmployeeEvaluation::class, $stafNonaktif]))->toBeFalse()
        ->and(Gate::forUser($leader)->allows('create', [EmployeeEvaluation::class, $manager]))->toBeFalse()
        ->and(Gate::forUser($stafBiasa)->allows('create', [EmployeeEvaluation::class, $stafSendiri]))->toBeFalse();
});

test('gate view membuka hasil untuk penilai, admin, manager ops tetapi tidak untuk yang dinilai', function () {
    $branch = evalPolicyBranch('Cabang A');
    $leader = evalPolicyLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

    $evaluation = evalPolicyRow($leader, $subject);

    expect(Gate::forUser($leader)->allows('view', $evaluation))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $evaluation))->toBeTrue()
        ->and(Gate::forUser($ops)->allows('view', $evaluation))->toBeTrue()
        ->and(Gate::forUser($subject)->allows('view', $evaluation))->toBeFalse()
        ->and(Gate::forUser($finance)->allows('view', $evaluation))->toBeFalse();
});

test('gate update hanya untuk penilai yang menulis baris itu', function () {
    $branch = evalPolicyBranch('Cabang A');
    $leader = evalPolicyLeader($branch);
    $leaderLain = evalPolicyLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);

    $evaluation = evalPolicyRow($leader, $subject);

    expect(Gate::forUser($leader)->allows('update', $evaluation))->toBeTrue()
        ->and(Gate::forUser($leaderLain)->allows('update', $evaluation))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $evaluation))->toBeFalse()
        ->and(Gate::forUser($ops)->allows('update', $evaluation))->toBeFalse()
        ->and(Gate::forUser($subject)->allows('update', $evaluation))->toBeFalse();
});

function evalValidate(array $data): Validator
{
    $request = new EvaluationRequest;
    $validator = ValidatorFacade::make($data, $request->rules(), $request->messages());
    $request->withValidator($validator);

    return $validator;
}

test('request menolak skor di luar 1 sampai 5 dan kriteria yang belum diisi', function () {
    $branch = evalPolicyBranch('Cabang A');
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $base = ['subject_id' => $subject->id, 'period' => '2026-12'];

    $kurangSatu = evalValidate($base + ['scores' => array_slice(evalPolicyScores(), 0, 4)]);
    expect($kurangSatu->errors()->keys())->toBe(['scores.Kehadiran']);

    $nol = evalValidate($base + ['scores' => array_merge(evalPolicyScores(), ['Kehadiran' => 0])]);
    expect($nol->errors()->has('scores.Kehadiran'))->toBeTrue();

    $enam = evalValidate($base + ['scores' => array_merge(evalPolicyScores(), ['Kehadiran' => 6])]);
    expect($enam->errors()->has('scores.Kehadiran'))->toBeTrue();

    $pecahan = evalValidate($base + ['scores' => array_merge(evalPolicyScores(), ['Kehadiran' => '4.5'])]);
    expect($pecahan->errors()->has('scores.Kehadiran'))->toBeTrue();

    $teks = evalValidate($base + ['scores' => array_merge(evalPolicyScores(), ['Kehadiran' => 'tinggi'])]);
    expect($teks->errors()->has('scores.Kehadiran'))->toBeTrue();
});

test('request menolak kunci kriteria asing, periode masa depan, dan catatan kepanjangan', function () {
    $branch = evalPolicyBranch('Cabang A');
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);
    $base = ['subject_id' => $subject->id, 'period' => '2026-12'];

    $asing = evalValidate($base + ['scores' => array_merge(evalPolicyScores(), ['Keramahan' => 5])]);
    expect($asing->errors()->has('scores'))->toBeTrue();

    $masaDepan = evalValidate(['subject_id' => $subject->id, 'period' => '2027-01', 'scores' => evalPolicyScores()]);
    expect($masaDepan->errors()->has('period'))->toBeTrue();

    $formal = evalValidate(['subject_id' => $subject->id, 'period' => '2026-1', 'scores' => evalPolicyScores()]);
    expect($formal->errors()->has('period'))->toBeTrue();

    $panjang = evalValidate($base + ['scores' => evalPolicyScores(), 'note' => str_repeat('a', 1001)]);
    expect($panjang->errors()->has('note'))->toBeTrue();
});

test('request menerima payload sah termasuk skor berbentuk teks dari form', function () {
    $branch = evalPolicyBranch('Cabang A');
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    $valid = evalValidate([
        'subject_id' => $subject->id,
        'period' => '2026-12',
        'scores' => array_map(fn ($score) => (string) $score, evalPolicyScores()),
        'note' => 'Disiplin dan cepat belajar.',
    ]);

    expect($valid->fails())->toBeFalse();
});

test('gate view menolak penilai yang menunya dicabut atau bukan leader', function () {
    $branch = evalPolicyBranch('Cabang A');
    $leader = evalPolicyLeader($branch);
    $subject = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_active' => true]);

    $evaluation = evalPolicyRow($leader, $subject);

    // §3: menu tidak dicentang = ditolak middleware, bukan disembunyikan saja.
    $leader->forceFill(['staff_menus' => []])->save();
    expect(Gate::forUser($leader->fresh())->allows('view', $evaluation))->toBeFalse();

    $leader->forceFill(['staff_menus' => ['penilaian_karyawan'], 'is_leader' => false])->save();
    expect(Gate::forUser($leader->fresh())->allows('view', $evaluation))->toBeFalse();

    $leader->forceFill(['is_leader' => true])->save();
    expect(Gate::forUser($leader->fresh())->allows('view', $evaluation))->toBeTrue();
});
