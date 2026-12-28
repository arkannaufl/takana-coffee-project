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

it('merender tombol sekunder dan tautan mengikuti gaya tombol halaman galat', function () {
    $secondary = Blade::render('<x-ui.btn variant="secondary">Batal</x-ui.btn>');
    $link = Blade::render('<x-ui.btn href="/cabang">Cabang</x-ui.btn>');

    expect($secondary)
        ->toContain('border border-gray-300 bg-white')
        ->toContain('shadow-theme-xs')
        ->toContain('text-gray-700')
        ->toContain('dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300')
        ->not->toContain('bg-coffee-50')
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

it('menulis deskripsi keadaan kosong sebagai teks, bukan atribut', function () {
    $html = Blade::render('<x-ui.empty title="Tidak ada jadwal." description="Tambahkan jadwal untuk tanggal ini." />');

    expect($html)
        ->toContain('Tambahkan jadwal untuk tanggal ini.</p>')
        ->not->toContain('description="');
});

it('memakai ilustrasi keadaan kosong sesuai jenis halaman', function (string $ilustrasi, string $penanda) {
    $html = Blade::render('<x-ui.empty title="Kosong" ilustrasi="'.$ilustrasi.'" />');

    expect($html)
        ->toContain($penanda)
        ->toContain('size-28 items-center justify-center rounded-full bg-coffee-200/70')
        ->toContain('dark:bg-brand-500/25')
        ->not->toContain('border border-coffee-300')
        ->toContain('h-11 w-16 text-brand-500 dark:text-brand-300');
})->with([
    ['kotak', 'M52 58 L74 32'],
    ['kalender', 'M42 60 H158'],
    ['berkas', 'M118 26 V54 H146'],
    ['kas', 'M52 62 V96 M148 62 V96'],
    ['stok', 'M100 26 V64 M100 74 V116'],
    ['orang', 'M52 114 a48 48 0 0 1 96 0'],
]);

it('jatuh ke ilustrasi kotak bila nama ilustrasi tidak dikenal', function () {
    $html = Blade::render('<x-ui.empty title="Kosong" ilustrasi="entah" />');

    expect($html)->toContain('M52 58 L74 32');
});

it('menampilkan aksi filter pada satu baris terpisah', function () {
    $html = Blade::render('<x-ui.filter-actions reset="/contoh">Aksi kanan</x-ui.filter-actions>');

    expect($html)
        ->toContain('Saring')
        ->toContain('Atur ulang')
        ->toContain('href="/contoh"')
        ->toContain('Aksi kanan');
});

it('memakai baris aksi filter pada setiap form filter', function () {
    $tanpaBarisAksi = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($berkas) => str_ends_with($berkas->getFilename(), '.blade.php'))
        ->filter(function ($berkas) {
            $isi = file_get_contents($berkas->getPathname());

            return str_contains($isi, 'data-filter="') && ! str_contains($isi, '<x-ui.filter-actions');
        })
        ->map(fn ($berkas) => $berkas->getRelativePathname())
        ->values()
        ->all();

    expect($tanpaBarisAksi)->toBe([]);
});

it('memilih ilustrasi pada setiap pemakaian keadaan kosong', function () {
    $tanpaIlustrasi = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($berkas) => str_ends_with($berkas->getFilename(), '.blade.php'))
        ->filter(function ($berkas) {
            preg_match_all('/<x-ui\.empty[^>]*>/', file_get_contents($berkas->getPathname()), $cocok);

            foreach ($cocok[0] as $tag) {
                if (! str_contains($tag, 'ilustrasi=')) {
                    return true;
                }
            }

            return false;
        })
        ->map(fn ($berkas) => $berkas->getRelativePathname())
        ->values()
        ->all();

    expect($tanpaIlustrasi)->toBe([]);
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

it('memisahkan footer modal dari area gulir dan menghubungkan tombol simpan ke form', function () {
    $html = Blade::render('<x-ui.form-modal id="contoh" title="Tambah" action="/contoh"><p>Isi</p></x-ui.form-modal>');

    expect($html)
        ->toContain('id="contoh-form"')
        ->toContain('data-modal-footer')
        ->toContain('form="contoh-form"')
        ->toContain('overflow-y-auto');

    // Tombol simpan harus berada di luar area gulir supaya selalu terlihat.
    $posisiForm = strpos($html, '</form>');
    $posisiTombol = strpos($html, 'form="contoh-form"');

    expect($posisiForm)->not->toBeFalse()
        ->and($posisiTombol)->toBeGreaterThan($posisiForm);
});

it('membungkus checkbox dengan area klik 24px', function () {
    $html = Blade::render('<x-ui.checkbox id="pilih" name="pilih" />');

    expect($html)
        ->toContain('<label')
        ->toContain('size-6')
        ->toContain('form-checkbox')
        ->toContain('id="pilih"');
});

it('menempelkan kolom aksi tabel di layar kecil', function () {
    $denganAksi = Blade::render('<x-ui.table :headers="[\'Cabang\', [\'label\' => \'Aksi\', \'align\' => \'right\']]" />');
    $tanpaAksi = Blade::render('<x-ui.table :headers="[\'Cabang\', [\'label\' => \'Total\', \'align\' => \'right\']]" />');

    expect($denganAksi)->toContain('table-aksi')
        ->and($tanpaAksi)->not->toContain('table-aksi');
});

it('memperluas area klik tautan remah roti ke 36px', function () {
    $html = Blade::render('<x-ui.breadcrumb :items="[[\'label\' => \'Beranda\', \'url\' => \'/\'], [\'label\' => \'Stok\']]" />');

    expect($html)->toContain('-my-2')->toContain('py-2');
});
