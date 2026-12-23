<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('route sop.index terdaftar', function () {
    expect(Route::has('sop.index'))->toBeTrue();
});

test('admin melihat menu SOP dan resep tanpa label segera hadir', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('SOP &amp; Resep', false)
        ->assertSee(route('sop.index'), false)
        ->assertDontSee('Segera hadir');
});

test('manager operasional melihat menu SOP dan resep', function () {
    $this->actingAs(sopPageOps())
        ->get(route('manager.dashboard'))
        ->assertOk()
        ->assertSee('SOP &amp; Resep', false)
        ->assertSee(route('sop.index'), false)
        ->assertDontSee('Segera hadir');
});

test('manager keuangan dan purchasing tidak melihat menu SOP', function () {
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);

    foreach ([$keuangan, $purchasing] as $manager) {
        $this->actingAs($manager)
            ->get(route('manager.dashboard'))
            ->assertOk()
            ->assertDontSee(route('sop.index'), false);
    }
});

test('staf non-leader tanpa checklist melihat menu SOP', function () {
    $this->actingAs(sopPageStaf(['staff_menus' => []]))
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertSee('SOP &amp; Resep', false)
        ->assertSee(route('sop.index'), false)
        ->assertDontSee('Segera hadir');
});

test('staf leader melihat menu SOP', function () {
    $this->actingAs(sopPageStaf(['is_leader' => true, 'staff_menus' => ['penilaian_karyawan']]))
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertSee('SOP &amp; Resep', false)
        ->assertSee(route('sop.index'), false);
});

test('admin compro tidak melihat menu SOP', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin_compro', 'is_active' => true]))
        ->get(route('compro.dashboard'))
        ->assertOk()
        ->assertDontSee(route('sop.index'), false);
});

test('menu baru tidak menambah whitelist route yang belum ada', function () {
    expect(menuRoutesBelumAda())->toHaveCount(3);
});
