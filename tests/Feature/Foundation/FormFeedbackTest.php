<?php

use App\Models\Item;
use App\Models\User;

test('checkbox dirender dengan value 1 dan status checked', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $html = $this->actingAs($admin)->get('/admin/items')->assertOk()->getContent();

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

    // Halaman daftar tidak lagi punya form per baris: keadaan awal ubah dikirim
    // lewat data-fields pada tombol ubah, jadi yang diuji nilai JSON-nya.
    $html = $this->actingAs($admin)->get('/admin/items')->assertOk()->getContent();
    $awalan = strpos($html, route('items.update', $item).'"');
    expect($awalan)->not->toBeFalse();

    $snippet = substr($html, (int) $awalan, 900);
    expect($snippet)->toContain('&quot;is_active&quot;:false');
});

test('kesalahan validasi tampil di halaman form', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->from('/admin/items')
        ->post('/admin/items', ['name' => '', 'unit' => 'kg', 'package_qty' => 1, 'package_price' => 1000, 'min_stock' => 0])
        ->assertRedirect('/admin/items');

    // Modal di halaman daftar ikut terbuka otomatis saat ada error.
    $this->actingAs($admin)
        ->get('/admin/items')
        ->assertOk()
        ->assertSee('data-modal-auto-open', false)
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
