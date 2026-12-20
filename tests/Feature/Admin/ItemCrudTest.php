<?php

use App\Models\Item;
use App\Models\User;

test('harga satuan dihitung dari harga kemasan', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/items', [
        'name' => 'Susu UHT',
        'unit' => 'liter',
        'package_qty' => 12,
        'package_price' => 120000,
        'min_stock' => 6,
    ])->assertRedirect('/admin/items');

    $item = Item::where('name', 'Susu UHT')->first();
    expect((float) $item->unit_price)->toBe(10000.0);
});

test('harga satuan ikut berubah saat harga kemasan diedit', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $item = Item::factory()->create(['package_qty' => 12, 'package_price' => 120000]);

    $this->actingAs($admin)->put("/admin/items/{$item->id}", [
        'name' => $item->name,
        'unit' => $item->unit->value,
        'package_qty' => 12,
        'package_price' => 240000,
        'min_stock' => 6,
    ])->assertRedirect('/admin/items');

    expect((float) $item->fresh()->unit_price)->toBe(20000.0);
});

test('package_qty nol ditolak', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/items', [
        'name' => 'Kopi',
        'unit' => 'kg',
        'package_qty' => 0,
        'package_price' => 100000,
    ])->assertSessionHasErrors('package_qty');
});

test('staf tidak bisa menambah barang', function () {
    $this->actingAs(User::factory()->create(['role' => 'staf']))
        ->post('/admin/items', ['name' => 'X'])
        ->assertForbidden();
});
