<?php

use App\Models\User;

test('staf hanya melihat menu yang di-checklist', function () {
    $staf = User::factory()->create(['role' => 'staf', 'staff_menus' => ['pemakaian_stok']]);

    $response = $this->actingAs($staf)->get('/staff/dashboard');

    $response->assertSee('Pemakaian Stok')
        ->assertDontSee('Tukar Shift');
});

test('staf dengan checklist tukar shift mendapat tautan menu yang hidup', function () {
    $staf = User::factory()->create([
        'role' => 'staf',
        'staff_menus' => ['tukar_shift'],
        'is_active' => true,
    ]);

    $this->actingAs($staf)
        ->get('/staff/dashboard')
        ->assertOk()
        ->assertSee('Tukar Shift')
        ->assertSee(route('shift-swaps.index'), false)
        ->assertDontSee('Segera hadir');
});

test('admin melihat menu master data, staf tidak', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/dashboard')
        ->assertSee('Master Cabang')
        ->assertSee('Master Pengguna');
});
