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
        'purchases/form.blade.php',
        'stock/index.blade.php',
        'stock-usages/form.blade.php',
        'transfers/form.blade.php',
    ];

    foreach ($views as $view) {
        expect(file_get_contents(resource_path('views/'.$view)))->toContain('x-data');
    }

    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    expect($manifest)->toHaveKey('resources/js/app.js');
});
