<?php

use App\Models\Branch;
use App\Models\Item;
use App\Models\User;

test('halaman master data bisa dirender admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Branch::factory()->count(2)->create();
    Item::factory()->count(2)->create();

    $branch = Branch::query()->first();
    $item = Item::query()->first();
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);

    $this->actingAs($admin)->get('/admin/branches')->assertOk();
    $this->actingAs($admin)->get('/admin/users')->assertOk();
    $this->actingAs($admin)->get('/admin/items')->assertOk();
    // Tambah/ubah master data lewat modal di halaman daftar, bukan halaman baru.
    $this->actingAs($admin)->get('/admin/branches')->assertOk()
        ->assertSee('data-modal-open="cabang-modal"', false)
        ->assertSee(route('branches.update', $branch), false);

    $this->actingAs($admin)->get('/admin/users')->assertOk()
        ->assertSee('data-modal-open="pengguna-modal"', false)
        ->assertSee(route('users.update', $manager), false);

    $this->actingAs($admin)->get('/admin/items')->assertOk()
        ->assertSee('data-modal-open="barang-modal"', false)
        ->assertSee(route('items.update', $item), false);
});

test('export cabang pengguna dan barang menghasilkan xlsx', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Branch::factory()->create();
    Item::factory()->create();

    foreach (['branches', 'users', 'items'] as $subject) {
        $this->actingAs($admin)
            ->get("/exports/{$subject}")
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
});
