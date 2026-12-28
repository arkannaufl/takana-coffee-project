<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Manager lintas cabang
|--------------------------------------------------------------------------
| Manager menangani semua cabang, jadi jadwal, modal, dashboard, dan export
| tidak boleh dibatasi ke cabang tempat manager terdaftar.
*/

function crossBranchFixtures(): array
{
    $branchA = Branch::factory()->create(['name' => 'Cabang Alpha']);
    $branchB = Branch::factory()->create(['name' => 'Cabang Beta']);
    $manager = User::factory()->create([
        'role' => 'manager',
        'division' => 'operasional',
        'branch_id' => $branchA->id,
        'name' => 'Mira Ops',
    ]);
    $staffA = User::factory()->create(['role' => 'staf', 'branch_id' => $branchA->id, 'name' => 'Sari Alpha']);
    $staffB = User::factory()->create(['role' => 'staf', 'branch_id' => $branchB->id, 'name' => 'Budi Beta']);
    $shift = Shift::create([
        'name' => 'Pagi Lintas',
        'start_time' => '07:00',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ]);

    return compact('branchA', 'branchB', 'manager', 'staffA', 'staffB', 'shift');
}

it('menampilkan jadwal staf dari semua cabang pada daftar jadwal manager', function () {
    $data = crossBranchFixtures();
    $tanggal = now()->addDay()->toDateString();

    foreach ([[$data['staffA'], $data['branchA']], [$data['staffB'], $data['branchB']]] as [$staf, $cabang]) {
        ShiftSchedule::create([
            'user_id' => $staf->id,
            'shift_id' => $data['shift']->id,
            'branch_id' => $cabang->id,
            'work_date' => $tanggal,
            'created_by' => $data['manager']->id,
        ]);
    }

    $this->actingAs($data['manager'])->get('/manager/schedules')
        ->assertOk()
        ->assertSee('Sari Alpha')
        ->assertSee('Budi Beta');
});

it('membuat jadwal untuk staf cabang lain tanpa ditolak', function () {
    $data = crossBranchFixtures();
    $tanggal = now()->addDay()->toDateString();

    $this->actingAs($data['manager'])->post('/manager/schedules', [
        'user_id' => $data['staffB']->id,
        'shift_id' => $data['shift']->id,
        'branch_id' => $data['branchB']->id,
        'work_date' => $tanggal,
    ])->assertRedirect('/manager/schedules')->assertSessionHasNoErrors();

    $jadwal = ShiftSchedule::where('user_id', $data['staffB']->id)->sole();
    expect((int) $jadwal->branch_id)->toBe($data['branchB']->id);
});

it('mengubah dan menghapus jadwal staf cabang lain', function () {
    $data = crossBranchFixtures();
    $jadwal = ShiftSchedule::create([
        'user_id' => $data['staffB']->id,
        'shift_id' => $data['shift']->id,
        'branch_id' => $data['branchB']->id,
        'work_date' => now()->addDay()->toDateString(),
        'created_by' => $data['manager']->id,
    ]);

    $this->actingAs($data['manager'])->put("/manager/schedules/{$jadwal->id}", [
        'user_id' => $data['staffB']->id,
        'shift_id' => $data['shift']->id,
        'branch_id' => $data['branchB']->id,
        'work_date' => now()->addDays(2)->toDateString(),
    ])->assertRedirect('/manager/schedules')->assertSessionHasNoErrors();

    expect($jadwal->fresh()->work_date->toDateString())->toBe(now()->addDays(2)->toDateString());

    $this->actingAs($data['manager'])->delete("/manager/schedules/{$jadwal->id}")
        ->assertRedirect('/manager/schedules');

    expect(ShiftSchedule::whereKey($jadwal->id)->exists())->toBeFalse();
});

it('menawarkan staf dari semua cabang pada form jadwal manager', function () {
    $data = crossBranchFixtures();

    $html = $this->actingAs($data['manager'])->get('/manager/schedules')->assertOk()->getContent();

    expect($html)->toContain('Sari Alpha')
        ->and($html)->toContain('Budi Beta');
});

it('menghitung presensi semua cabang pada dashboard manager operasional', function () {
    $data = crossBranchFixtures();

    foreach ([[$data['staffA'], $data['branchA']], [$data['staffB'], $data['branchB']]] as [$staf, $cabang]) {
        Attendance::create([
            'user_id' => $staf->id,
            'branch_id' => $cabang->id,
            'shift_schedule_id' => null,
            'work_date' => today(),
            'status' => 'hadir',
            'check_in_at' => now()->setTime(7, 0),
            'check_out_at' => now()->setTime(16, 0),
            'is_auto_checkout' => false,
        ]);
    }

    $this->actingAs($data['manager'])->get('/manager/dashboard')
        ->assertOk()
        ->assertViewHas('attendance', fn ($nilai) => $nilai['total'] === 2);
});

it('mengekspor jadwal semua cabang untuk manager', function () {
    $data = crossBranchFixtures();
    $tanggal = now()->addDay()->toDateString();

    foreach ([[$data['staffA'], $data['branchA']], [$data['staffB'], $data['branchB']]] as [$staf, $cabang]) {
        ShiftSchedule::create([
            'user_id' => $staf->id,
            'shift_id' => $data['shift']->id,
            'branch_id' => $cabang->id,
            'work_date' => $tanggal,
            'created_by' => $data['manager']->id,
        ]);
    }

    $baris = readXlsxRows($this->actingAs($data['manager'])->get(route('exports.download', 'schedules')));

    expect($baris)->toHaveCount(3)
        ->and($baris[1][2])->toBe('Cabang Alpha')
        ->and($baris[2][2])->toBe('Cabang Beta');
});
