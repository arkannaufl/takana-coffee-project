<?php

use App\Models\User;

test('sidebar admin memuat tautan master data yang valid', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(route('branches.index'), false)
        ->assertSee(route('users.index'), false)
        ->assertSee(route('items.index'), false);
});

test('sidebar manager ops hanya memuat tautan pengguna', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($ops)->get(route('manager.dashboard'))
        ->assertOk()
        ->assertSee(route('users.index'), false)
        ->assertDontSee(route('branches.index'), false)
        ->assertDontSee(route('items.index'), false);
});

test('sidebar manager purchasing hanya memuat tautan barang', function () {
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing']);

    $this->actingAs($purchasing)->get(route('manager.dashboard'))
        ->assertOk()
        ->assertSee(route('items.index'), false)
        ->assertDontSee(route('users.index'), false)
        ->assertDontSee(route('branches.index'), false);
});

test('sidebar manager keuangan tidak memuat tautan master data', function () {
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);

    $this->actingAs($keuangan)->get(route('manager.dashboard'))
        ->assertOk()
        ->assertDontSee(route('branches.index'), false)
        ->assertDontSee(route('users.index'), false)
        ->assertDontSee(route('items.index'), false);
});

test('sidebar tidak merender tautan mati', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    expect($response->getContent())->not->toContain('href="#"');
});
