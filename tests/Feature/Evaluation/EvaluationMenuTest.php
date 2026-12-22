<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

function evalMenuLeader(): User
{
    $branch = Branch::factory()->create(['name' => 'Cabang Menu']);

    return User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => true,
        'staff_menus' => ['penilaian_karyawan'],
        'is_active' => true,
    ]);
}

function evalMenuStaf(): User
{
    $branch = Branch::factory()->create(['name' => 'Cabang Staf']);

    return User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => [],
        'is_active' => true,
    ]);
}

test('route menu penilaian leader dan rekap sudah terdaftar', function () {
    expect(Route::has('staff.evaluations.index'))->toBeTrue()
        ->and(Route::has('evaluations.index'))->toBeTrue();
});

test('leader melihat menu penilaian yang hidup di sidebar', function () {
    $this->actingAs(evalMenuLeader())
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertSee('Penilaian Karyawan')
        ->assertSee(route('staff.evaluations.index'), false);
});

test('staf non-leader tidak melihat menu penilaian', function () {
    $this->actingAs(evalMenuStaf())
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertDontSee('Penilaian Karyawan');
});

test('admin dan manager operasional melihat menu rekap penilaian', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Penilaian Karyawan')
        ->assertSee(route('evaluations.index'), false)
        ->assertDontSee('Segera hadir');

    $this->actingAs($ops)
        ->get(route('manager.dashboard'))
        ->assertOk()
        ->assertSee('Penilaian Karyawan')
        ->assertSee(route('evaluations.index'), false)
        ->assertDontSee('Segera hadir');
});

test('manager keuangan dan purchasing tidak melihat menu rekap penilaian', function () {
    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);

    $this->actingAs($finance)->get(route('manager.dashboard'))->assertOk()->assertDontSee('Penilaian Karyawan');
    $this->actingAs($purchasing)->get(route('manager.dashboard'))->assertOk()->assertDontSee('Penilaian Karyawan');
});

test('label segera hadir tidak muncul untuk menu penilaian', function () {
    $html = $this->actingAs(evalMenuLeader())->get(route('staff.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Penilaian Karyawan')
        ->and($html)->not->toMatch('/Penilaian Karyawan[\s\S]{0,400}Segera hadir/');
});
