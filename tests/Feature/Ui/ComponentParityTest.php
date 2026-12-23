<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;

// Uji lapisan komponen UI terhadap kelas demo (docs/ui-porting).
// Kelas acuan diambil apa adanya dari takana-demo-ui/src/partials.

it('merender kartu dengan kelas demo', function () {
    $html = Blade::render('<x-ui.card title="Ringkasan">Isi</x-ui.card>');

    expect($html)
        ->toContain('rounded-2xl border border-coffee-200 bg-coffee-100')
        ->toContain('dark:border-coffee-800 dark:bg-coffee-card')
        ->toContain('Ringkasan')
        ->toContain('Isi');
});

it('merender tombol utama dengan token demo, bukan brand-300 terang', function () {
    $html = Blade::render('<x-ui.btn>Simpan</x-ui.btn>');

    expect($html)
        ->toContain('bg-brand-500')
        ->toContain('hover:bg-brand-600')
        ->toContain('dark:bg-brand-300 dark:text-brand-950')
        ->not->toContain('bg-brand-300 px-4');
});

it('merender tombol sekunder dan tautan sesuai demo', function () {
    $secondary = Blade::render('<x-ui.btn variant="secondary">Batal</x-ui.btn>');
    $link = Blade::render('<x-ui.btn href="/cabang">Cabang</x-ui.btn>');

    expect($secondary)
        ->toContain('border-coffee-200 bg-coffee-50')
        ->toContain('text-gray-700')
        ->and($link)->toContain('<a')
        ->and($link)->toContain('href="/cabang"');
});

it('merender badge per status dengan palet demo', function () {
    $menunggu = Blade::render('<x-ui.badge tone="amber">Menunggu</x-ui.badge>');
    $disetujui = Blade::render('<x-ui.badge tone="green">Disetujui</x-ui.badge>');
    $ditolak = Blade::render('<x-ui.badge tone="red">Ditolak</x-ui.badge>');
    $final = Blade::render('<x-ui.badge tone="gray">Final</x-ui.badge>');

    expect($menunggu)->toContain('bg-amber-100')->toContain('text-amber-700')->toContain('ring-amber-600/10')
        ->and($disetujui)->toContain('bg-green-100')->toContain('text-green-700')->toContain('ring-green-600/10')
        ->and($ditolak)->toContain('bg-red-100')->toContain('text-red-700')->toContain('ring-red-600/10')
        ->and($final)->toContain('bg-coffee-200')->toContain('text-gray-700')->not->toContain('ring-1');

    // Dasar badge sama untuk semua tone ber-ring.
    expect($menunggu)->toContain('rounded-full')
        ->and($menunggu)->toContain('px-2.5 py-1')
        ->and($menunggu)->toContain('text-xs font-medium')
        ->and($menunggu)->toContain('ring-inset');
});

it('merender tabel dengan kepala tabel bergaya demo', function () {
    $html = Blade::render(
        '<x-ui.table :headers="[\'Cabang\', [\'label\' => \'Total\', \'align\' => \'right\']]"><tr><td class="table-td">Rawamangun</td><td class="table-td table-num">1.500</td></tr></x-ui.table>',
    );

    expect($html)
        ->toContain('border-y border-coffee-200 bg-coffee-50')
        ->toContain('table-th')
        ->toContain('text-end')
        ->toContain('Rawamangun');
});

it('merender keadaan kosong dengan bingkai putus-putus demo', function () {
    $html = Blade::render('<x-ui.empty title="Belum ada data">Coba ubah filter.</x-ui.empty>');

    expect($html)
        ->toContain('border-dashed border-coffee-200 bg-coffee-50')
        ->toContain('Belum ada data');
});

it('merender paginasi dengan halaman aktif berwarna brand', function () {
    $paginator = new LengthAwarePaginator(
        collect(range(1, 5)),
        30,
        10,
        2,
        ['path' => '/contoh'],
    );

    $html = Blade::render('<x-ui.pagination :paginator="$paginator" />', ['paginator' => $paginator]);

    expect($html)
        ->toContain('bg-brand-500')
        ->toContain('text-white dark:bg-brand-300 dark:text-brand-950')
        ->toContain('aria-current="page"')
        ->toContain('aria-label="Halaman sebelumnya"')
        ->toContain('aria-label="Halaman berikutnya"');
});
