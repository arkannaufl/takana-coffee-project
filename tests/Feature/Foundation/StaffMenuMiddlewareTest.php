<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'staff-menu:tukar_shift'])
        ->get('/uji-menu-staf', fn () => 'ok')
        ->name('uji.menu');
});

test('staf tanpa menu ditolak 403', function () {
    $staf = User::factory()->create(['role' => 'staf', 'staff_menus' => ['pemakaian_stok']]);

    $this->actingAs($staf)->get('/uji-menu-staf')->assertForbidden();
});

test('staf dengan menu diizinkan', function () {
    $staf = User::factory()->create(['role' => 'staf', 'staff_menus' => ['tukar_shift']]);

    $this->actingAs($staf)->get('/uji-menu-staf')->assertOk();
});

test('manager tidak terkena filter menu staf', function () {
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($manager)->get('/uji-menu-staf')->assertOk();
});
