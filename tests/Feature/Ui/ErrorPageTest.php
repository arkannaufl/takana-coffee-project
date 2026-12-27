<?php

use App\Models\User;

it('menampilkan halaman 404 yang mendukung mode gelap', function () {
    $respon = $this->get('/rute-yang-tidak-ada');

    $respon->assertNotFound();
    $respon->assertSee('Halaman tidak ditemukan');
    $respon->assertSee('dark:bg-coffee-900', false);
    $respon->assertSee('404-dark.svg', false);
});

it('menandai html gelap saat cookie theme bernilai dark', function () {
    $respon = $this->withUnencryptedCookie('theme', 'dark')->get('/rute-yang-tidak-ada');

    $respon->assertNotFound();
    $respon->assertSee('class="dark"', false);
});

it('menampilkan halaman 403 tanpa elemen khusus mode terang', function () {
    $staf = User::factory()->create(['role' => 'staff']);

    $respon = $this->actingAs($staf)->get('/admin/users');

    $respon->assertForbidden();
    $respon->assertSee('Akses ditolak');
    $respon->assertSee('dark:text-gray-400', false);
    $respon->assertDontSee('bg-white text-gray-900', false);
});

it('memakai ilustrasi 403 pada halaman akses ditolak', function () {
    $staf = User::factory()->create(['role' => 'staff']);

    $respon = $this->actingAs($staf)->get('/admin/users');

    $respon->assertForbidden();
    $respon->assertSee('images/error/403.svg', false);
    $respon->assertSee('images/error/403-dark.svg', false);
    $respon->assertDontSee('images/error/404.svg', false);
});

it('memakai ilustrasi sesuai kode galatnya', function (string $kode) {
    $html = view("errors.{$kode}")->render();

    expect($html)
        ->toContain("images/error/{$kode}.svg")
        ->toContain("images/error/{$kode}-dark.svg")
        ->toContain(">{$kode}<");
})->with(['401', '403', '404', '419', '429', '500', '503']);
