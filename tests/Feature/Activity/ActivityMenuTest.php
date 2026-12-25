<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('route log aktivitas terdaftar tanpa route kelola maupun halaman detail', function () {
    expect(Route::has('activity.index'))->toBeTrue()
        ->and(Route::has('activity.show'))->toBeFalse()
        ->and(Route::has('activity.create'))->toBeFalse()
        ->and(Route::has('activity.update'))->toBeFalse()
        ->and(Route::has('activity.destroy'))->toBeFalse();
});

test('admin melihat menu log aktivitas tanpa label segera hadir', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Log Aktivitas')
        ->assertSee(route('activity.index'), false)
        ->assertDontSee('Segera hadir');
});

test('seluruh manager melihat menu log aktivitas', function () {
    foreach (['operasional', 'keuangan', 'purchasing'] as $division) {
        $manager = User::factory()->create(['role' => 'manager', 'division' => $division, 'is_active' => true]);

        $this->actingAs($manager)
            ->get(route('manager.dashboard'))
            ->assertOk()
            ->assertSee(route('activity.index'), false);
    }
});

test('staf hanya melihat menu log aktivitas bila checklist dicentang', function () {
    $denganChecklist = User::factory()->create([
        'role' => 'staf',
        'staff_menus' => ['log_aktivitas'],
        'is_active' => true,
    ]);

    $tanpaChecklist = User::factory()->create([
        'role' => 'staf',
        'staff_menus' => [],
        'is_active' => true,
    ]);

    $this->actingAs($denganChecklist)
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertSee(route('activity.index'), false);

    $this->actingAs($tanpaChecklist)
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertDontSee(route('activity.index'), false);
});

test('admin compro tidak melihat menu log aktivitas', function () {
    $compro = User::factory()->create(['role' => 'admin_compro', 'is_active' => true]);

    $this->actingAs($compro)
        ->get(route('compro.dashboard'))
        ->assertOk()
        ->assertDontSee(route('activity.index'), false);
});

test('menu baru menyusutkan whitelist route yang belum ada menjadi tiga', function () {
    expect(menuRoutesBelumAda())->toHaveCount(2)
        ->and(menuRoutesBelumAda())->not->toContain('staff.activity.index');
});
