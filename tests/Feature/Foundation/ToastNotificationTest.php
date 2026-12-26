<?php

use App\Models\User;

// Semua pesan sementara memakai komponen toast: satu tumpukan di kanan atas,
// bukan kotak alert di dalam alur halaman.

it('menampilkan pesan berhasil sebagai toast', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $html = $this->actingAs($admin)
        ->withSession(['status' => 'Cabang berhasil dibuat.'])
        ->get(route('branches.index'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('data-toast-stack')
        ->toContain('data-toast')
        ->toContain('Cabang berhasil dibuat.')
        ->toContain('Berhasil')
        ->toContain('border-green-500/80')
        ->toContain('bg-green-50');
});

it('menampilkan peringatan data dilewati sebagai toast kuning', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $html = $this->actingAs($admin)
        ->withSession(['bulk_dilewati' => '2 barang dilewati karena masih dipakai transaksi.'])
        ->get(route('items.index'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('Sebagian data dilewati')
        ->toContain('2 barang dilewati karena masih dipakai transaksi.')
        ->toContain('border-amber-500/80')
        ->toContain('bg-amber-50');
});

it('menampilkan pesan galat dari session sebagai toast merah', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $html = $this->actingAs($admin)
        ->withSession(['error' => 'Stok tidak cukup untuk transaksi ini.'])
        ->get(route('items.index'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('Stok tidak cukup untuk transaksi ini.')
        ->toContain('border-red-500/80')
        ->toContain('bg-red-50');
});

it('meringkas galat validasi ke dalam satu toast', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->from(route('items.index'))
        ->post(route('items.store'), [
            'name' => '',
            'unit' => '',
            'package_qty' => 0,
            'package_price' => 0,
            'min_stock' => 0,
        ])
        ->assertRedirect(route('items.index'));

    $html = $this->actingAs($admin)->get(route('items.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('Periksa kembali isian berikut:')
        ->toContain('data-toast-stack')
        ->toContain('Nama barang wajib diisi.')
        // Ringkasan galat tidak lagi dirender sebagai kotak alert di halaman.
        ->not->toContain('rounded-xl border border-red-200 bg-red-50');
});

it('tidak merender tumpukan toast saat tidak ada pesan', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $html = $this->actingAs($admin)->get(route('items.index'))->assertOk()->getContent();

    expect($html)->not->toContain('data-toast-stack');
});

it('memakai toast yang sama di halaman login saat gagal masuk', function () {
    User::factory()->create([
        'role' => 'admin',
        'is_active' => true,
        'email' => 'admin.toast@takana.test',
    ]);

    $this->from('/login')
        ->post('/login', ['email' => 'admin.toast@takana.test', 'password' => 'salah-total'])
        ->assertRedirect('/login');

    $html = $this->get('/login')->assertOk()->getContent();

    expect($html)
        ->toContain('data-toast-stack')
        ->toContain('Login gagal')
        ->toContain('border-red-500/80')
        // Semua toast menutup sendiri; tidak ada yang menggantung selamanya.
        ->toContain('data-duration="8000"')
        ->not->toContain('data-duration="0"');
});
