<?php

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\EmployeeEvaluation;
use App\Models\Setting;
use App\Models\User;
use App\Support\EvaluationQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-15 09:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function accCabang(string $name): Branch
{
    return Branch::factory()->create(['name' => $name]);
}

function accLeader(Branch $branch, string $name = 'Leader Cabang A'): User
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

function accStaf(Branch $branch, string $name): User
{
    return User::factory()->create([
        'name' => $name,
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => false,
        'staff_menus' => [],
        'is_active' => true,
    ]);
}

/**
 * @return array<string, int>
 */
function accSkor(int ...$nilai): array
{
    $criteria = EvaluationQuery::criteria();

    return collect($criteria)->mapWithKeys(fn (string $criterion, int $i) => [$criterion => $nilai[$i] ?? 5])->all();
}

test('alur penilaian karyawan ujung ke ujung sesuai FR-12', function () {
    // ── Persiapan: dua cabang, leader A, dua staf A, satu staf B, manager ops ──
    $branchA = accCabang('Cabang A');
    $branchB = accCabang('Cabang B');
    $leaderA = accLeader($branchA);
    $stafA1 = accStaf($branchA, 'Staf A1');
    $stafA2 = accStaf($branchA, 'Staf A2');
    $stafB1 = accStaf($branchB, 'Staf B1');
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    // (a) Leader A menilai A1 periode 2026-12 → 1 baris, total_score = rata-rata persis
    $skor = accSkor(4, 5, 3, 4, 5);
    $rataRata = round(array_sum($skor) / count($skor), 2);

    $this->actingAs($leaderA)
        ->post(route('staff.evaluations.store'), [
            'subject_id' => $stafA1->id,
            'period' => '2026-12',
            'scores' => $skor,
            'note' => 'Penilaian Desember.',
        ])
        ->assertRedirect();

    expect(EmployeeEvaluation::query()->count())->toBe(1);

    $penilaian = EmployeeEvaluation::query()->firstOrFail();

    expect($penilaian->evaluator_id)->toBe($leaderA->id)
        ->and($penilaian->subject_id)->toBe($stafA1->id)
        ->and($penilaian->period)->toBe('2026-12')
        ->and((float) $penilaian->total_score)->toBe($rataRata)
        ->and($penilaian->scores)->toBe($skor);

    // (b) Menilai ulang subjek & periode sama → tetap 1 baris, activity_logs mencatat update
    $this->actingAs($leaderA)
        ->post(route('staff.evaluations.store'), [
            'subject_id' => $stafA1->id,
            'period' => '2026-12',
            'scores' => accSkor(5, 5, 5, 5, 5),
            'note' => 'Direvisi.',
        ])
        ->assertRedirect();

    expect(EmployeeEvaluation::query()->count())->toBe(1)
        ->and((float) EmployeeEvaluation::query()->firstOrFail()->total_score)->toBe(5.0)
        ->and(ActivityLog::query()->where('action', 'update')->count())->toBe(1);

    // (c) Periode masa depan ditolak 422 dengan pesan Indonesia
    $this->actingAs($leaderA)
        ->post(route('staff.evaluations.store'), [
            'subject_id' => $stafA2->id,
            'period' => '2027-01',
            'scores' => accSkor(5, 5, 5, 5, 5),
        ])
        ->assertSessionHasErrors('period');

    expect(session('errors')->first('period'))->toBe('Periode tidak boleh masa depan.')
        ->and(EmployeeEvaluation::query()->count())->toBe(1);

    // (d) Staf cabang lain tidak boleh dinilai leader A → 403
    $this->actingAs($leaderA)
        ->post(route('staff.evaluations.store'), [
            'subject_id' => $stafB1->id,
            'period' => '2026-12',
            'scores' => accSkor(5, 5, 5, 5, 5),
        ])
        ->assertForbidden();

    expect(EmployeeEvaluation::query()->count())->toBe(1);

    // (e) Yang dinilai tidak bisa melihat skornya
    $this->actingAs($stafA1)->get(route('staff.evaluations.index'))->assertForbidden();
    $this->actingAs($stafA1)->get(route('staff.evaluations.show', $penilaian))->assertForbidden();

    // Leader A sebagai penilai tetap bisa membuka detailnya sendiri
    $this->actingAs($leaderA)->get(route('staff.evaluations.show', $penilaian))->assertOk();

    // (f) Admin membuka rekap → 200 dan rata-rata sama dengan data tersimpan
    $rekap = $this->actingAs($admin)->get(route('evaluations.index'))->assertOk();
    $baris = $rekap->viewData('rows');

    expect($baris->total())->toBe(1)
        ->and((float) $baris->first()->total_score)->toBe(5.0)
        ->and($rekap->viewData('summary')['average'])->toBe(5.0);

    // (g) Manager operasional boleh, manager keuangan tidak
    $this->actingAs($ops)->get(route('evaluations.index'))->assertOk();
    $this->actingAs($keuangan)->get(route('evaluations.index'))->assertForbidden();

    // (h) Export XLSX periode 2026-12 memuat baris A1 dengan rata-rata yang sama
    $xlsx = readXlsxRows($this->actingAs($admin)->get(route('exports.download', [
        'subject' => 'evaluations',
        'period' => '2026-12',
    ]))->assertOk());

    $header = $xlsx[0];
    $kolomKaryawan = array_search('Karyawan', $header, true);
    $kolomRata = array_search('Rata-rata', $header, true);

    expect($xlsx)->toHaveCount(2)
        ->and($xlsx[1][$kolomKaryawan])->toBe('Staf A1')
        ->and((float) $xlsx[1][$kolomRata])->toBe(5.0);

    // (i) Ruling 2: kriteria diubah jadi 3 aspek, rekap periode lama tetap utuh
    Setting::put('evaluation_criteria', ['Keramahan', 'Ketepatan Waktu', 'Tanggung Jawab']);

    expect(EvaluationQuery::criteria())->toBe(['Keramahan', 'Ketepatan Waktu', 'Tanggung Jawab']);

    $rekapLama = $this->actingAs($admin)->get(route('evaluations.index', ['period' => '2026-12']))->assertOk();
    $isiLama = $rekapLama->viewData('rows');

    expect($isiLama->total())->toBe(1)
        ->and((float) $isiLama->first()->total_score)->toBe(5.0)
        // lima aspek lama masih tampil sebagai kolom rekap
        ->and($rekapLama->viewData('columns'))->toHaveKeys([
            'Kedisiplinan',
            'Kualitas Kerja',
            'Kerja Sama',
            'Inisiatif',
            'Kehadiran',
        ])
        // aspek baru muncul sebagai kolom kosong, bukan menghapus baris lama
        ->and($rekapLama->viewData('columns'))->toHaveKey('Keramahan');

    $html = $rekapLama->getContent();

    foreach (['Kedisiplinan', 'Kualitas Kerja', 'Kerja Sama', 'Inisiatif', 'Kehadiran', 'Keramahan'] as $aspek) {
        expect($html)->toContain($aspek);
    }

    // Skor lama tetap bisa dibaca dari JSON tersimpan, dengan kunci aspek lama
    expect(EmployeeEvaluation::query()->firstOrFail()->scores)->toBe([
        'Kedisiplinan' => 5,
        'Kualitas Kerja' => 5,
        'Kerja Sama' => 5,
        'Inisiatif' => 5,
        'Kehadiran' => 5,
    ]);
});
