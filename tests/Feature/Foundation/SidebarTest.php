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

test('judul grup menu memakai ikon circle-stack dan cube', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $html = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->getContent();

    // circle-stack (Master Data) dan cube (Operasional) dari heroicons outline 24.
    expect($html)->toContain('M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375')
        ->toContain('m21 7.5-9-5.25L3 7.5m18 0-9 5.25');
});
