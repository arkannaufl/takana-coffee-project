<?php

use App\Models\Branch;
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

function evaluationUiLeader(): User
{
    $branch = Branch::factory()->create(['name' => 'Cabang UI']);

    User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['penilaian_karyawan'],
        'is_active' => true,
    ]);

    return User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => true,
        'staff_menus' => ['penilaian_karyawan'],
        'is_active' => true,
    ]);
}

it('menampilkan form penilaian dengan lima tombol skor per kriteria', function () {
    $leader = evaluationUiLeader();

    $html = $this->actingAs($leader)->get(route('staff.evaluations.create'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="evaluation-scores"')
        ->toContain('name="scores[Kedisiplinan]"')
        ->toContain('value="5"');
});

it('menampilkan rekap penilaian dengan kartu ringkasan dan filter', function () {
    evaluationUiLeader();

    $manager = User::factory()->create([
        'role' => 'manager',
        'division' => 'operasional',
        'is_active' => true,
    ]);

    $html = $this->actingAs($manager)->get(route('evaluations.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="evaluation-summary"')
        ->toContain('data-filter="evaluation-recap"')
        ->toContain('Rekap Penilaian Karyawan');
});

it('menampilkan daftar penilaian dengan filter periode', function () {
    $leader = evaluationUiLeader();

    $html = $this->actingAs($leader)->get(route('staff.evaluations.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-filter="evaluations"')
        ->toContain('Isi Penilaian');
});
