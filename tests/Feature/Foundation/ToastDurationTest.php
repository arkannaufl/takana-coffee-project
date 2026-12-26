<?php

use App\Models\User;

// Semua varian toast harus menutup sendiri: tidak boleh ada data-duration="0"
// yang membuat pesan menggantung sampai ditutup manual.

it('memberi durasi tutup otomatis pada setiap jenis toast', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $sesi = [
        ['status', 'Cabang berhasil dibuat.'],
        ['success', 'Data tersimpan.'],
        ['bulk_dilewati', '2 barang dilewati karena masih dipakai transaksi.'],
        ['warning', 'Stok menipis.'],
        ['error', 'Stok tidak cukup.'],
        ['info', 'Laporan sudah diperbarui.'],
    ];

    foreach ($sesi as [$kunci, $pesan]) {
        $html = $this->actingAs($admin)
            ->withSession([$kunci => $pesan])
            ->get(route('items.index'))
            ->assertOk()
            ->getContent();

        preg_match_all('/data-duration="(\d+)"/', $html, $cocok);

        expect($cocok[1])->not->toBeEmpty("Toast untuk sesi {$kunci} tidak dirender.");
        expect(array_filter($cocok[1], fn ($d) => (int) $d <= 0))->toBeEmpty("Toast {$kunci} tidak menutup sendiri.");
        expect(array_map('intval', $cocok[1]))->each->toBeLessThanOrEqual(15000);
    }
});

it('menutup toast sukses setelah durasi habis tanpa diklik', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $html = $this->actingAs($admin)
        ->withSession(['status' => 'Cabang berhasil dibuat.'])
        ->get(route('items.index'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('data-duration="5000"');
});
