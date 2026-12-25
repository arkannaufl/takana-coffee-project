<?php

/**
 * Form dinamis (pemakaian stok, pengajuan pembelian, transfer, penyesuaian stok)
 * memakai Alpine lewat x-data/x-for. Tanpa Alpine terdaftar di bundle, seluruh
 * form itu mati di browser walau test HTTP tetap hijau.
 */
test('alpinejs terdaftar dan dimuat oleh bundle aplikasi', function () {
    $package = json_decode(file_get_contents(base_path('package.json')), true);
    $deps = array_merge($package['dependencies'] ?? [], $package['devDependencies'] ?? []);
    expect($deps)->toHaveKey('alpinejs');

    $app = file_get_contents(resource_path('js/app.js'));
    expect($app)->toContain("from 'alpinejs'")
        ->and($app)->toContain('Alpine.start()');
});

test('view dinamis memakai alpine dan bundle build tersedia', function () {
    $views = [
        'purchases/index.blade.php',
        'stock/index.blade.php',
        'stock-usages/index.blade.php',
        'transfers/index.blade.php',
    ];

    // Isian form bisa pindah ke partial (_fields) yang di-include halaman,
    // jadi x-data dicari di view beserta partial satu tingkat di bawahnya.
    $gabungan = function (string $view): string {
        $teks = file_get_contents(resource_path('views/'.$view));
        preg_match_all("/@include\('([^']+)'/", $teks, $cocok);

        foreach ($cocok[1] as $partial) {
            $path = resource_path('views/'.str_replace('.', '/', $partial).'.blade.php');

            if (is_file($path)) {
                $teks .= file_get_contents($path);
            }
        }

        return $teks;
    };

    foreach ($views as $view) {
        expect($gabungan($view))->toContain('x-data');
    }

    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    expect($manifest)->toHaveKey('resources/js/app.js');
});
