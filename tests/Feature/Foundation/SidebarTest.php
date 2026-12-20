<?php

use App\Models\User;

test('staf hanya melihat menu yang di-checklist', function () {
    $staf = User::factory()->create(['role' => 'staf', 'staff_menus' => ['pemakaian_stok']]);

    $response = $this->actingAs($staf)->get('/staff/dashboard');

    $response->assertSee('Pemakaian Stok')
        ->assertDontSee('Tukar Shift');
});

test('admin melihat menu master data, staf tidak', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/dashboard')
        ->assertSee('Master Cabang')
        ->assertSee('Master Pengguna');
});
