<?php

use App\Models\Item;
use App\Models\User;

test('checkbox dirender dengan value 1 dan status checked', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $html = $this->actingAs($admin)->get('/admin/items/create')->assertOk()->getContent();

    expect($html)->toMatch('/name="is_active"[\s\S]{0,400}?value="1"/')
        ->and($html)->not->toMatch('/name="is_active"[\s\S]{0,200}?value=""/')
        ->and($html)->toMatch('/name="is_active"[\s\S]{0,400}?checked/');
});

test('checkbox yang tidak dicentang tidak membawa atribut checked', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $item = Item::create([
        'name' => 'Barang Nonaktif',
        'unit' => 'kg',
        'package_qty' => 1,
        'package_price' => 10000,
        'min_stock' => 0,
        'is_active' => false,
    ]);

    $html = $this->actingAs($admin)->get('/admin/items/'.$item->id.'/edit')->assertOk()->getContent();
    $snippet = substr($html, strpos($html, 'name="is_active"'), 400);

    // Kelas Tailwind memakai varian checked:, jadi yang dicek adalah atribut checked itu sendiri.
    expect($snippet)->toContain('value="1"')
        ->and($snippet)->not->toMatch('/\schecked(?=[\s>])/');
});

test('kesalahan validasi tampil di halaman form', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->from('/admin/items/create')
        ->post('/admin/items', ['name' => '', 'unit' => 'kg', 'package_qty' => 1, 'package_price' => 1000, 'min_stock' => 0])
        ->assertRedirect('/admin/items/create');

    // assertSee sekaligus membuktikan error bag sampai ke halaman form.
    $this->actingAs($admin)
        ->get('/admin/items/create')
        ->assertOk()
        ->assertSee('Periksa kembali isian berikut:')
        ->assertSee('Nama barang wajib diisi.');
});

test('pesan status dari session tampil setelah redirect', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->post('/admin/items', ['name' => 'Barang Pesan Uji', 'unit' => 'kg', 'package_qty' => '1', 'package_price' => '10000', 'min_stock' => '0', 'is_active' => '1'])
        ->assertRedirect(route('items.index'));

    $this->actingAs($admin)
        ->get(route('items.index'))
        ->assertOk()
        ->assertSee('Barang berhasil dibuat.');
});
