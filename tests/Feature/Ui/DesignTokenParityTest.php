<?php

// Uji paritas token & utility CSS terhadap demo takana-demo-ui.
// Sumber acuan: takana-demo-ui/src/css/style.css baris 44-367.

it('memuat token @theme yang dipakai markup demo', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    $tokens = [
        '--font-poppins',
        '--breakpoint-2xsm',
        '--breakpoint-xsm',
        '--breakpoint-3xl',
        '--text-heading-one',
        '--text-heading-six',
        '--text-title-lg',
        '--text-title-sm',
        '--color-primary',
        '--color-secondary',
        '--color-accent',
        '--color-blue-500',
        '--color-sky-500',
        '--shadow-theme-md',
        '--shadow-theme-sm',
        '--shadow-theme-xl',
        '--shadow-focus-ring',
        '--z-index-999',
    ];

    foreach ($tokens as $token) {
        expect($css)->toContain($token);
    }

    // Nilai token harus sama dengan demo, bukan mendekati.
    expect($css)->toContain('--color-brand-950: #1d1410')
        ->and($css)->toContain('--color-coffee-card: #271b16')
        ->and($css)->toContain('--text-title-sm: 18px');
});

it('memuat utility komponen menu dan scrollbar dari demo', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    $utilities = [
        'menu-item',
        'menu-item-active',
        'menu-item-inactive',
        'menu-item-icon-active',
        'menu-item-icon-inactive',
        'menu-item-arrow',
        'menu-item-arrow-active',
        'menu-item-arrow-inactive',
        'menu-dropdown-item',
        'menu-dropdown-item-active',
        'menu-dropdown-item-inactive',
        'nav-icon-item',
        'nav-icon-item-active',
        'nav-icon-item-inactive',
        'no-scrollbar',
        'custom-scrollbar',
    ];

    foreach ($utilities as $utility) {
        expect($css)->toContain("@utility {$utility} ");
    }

    // Utility dokumentasi TailAdmin tidak boleh ikut.
    expect($css)->not->toContain('@utility docs-menu-item');
});

it('memakai varian gelap ber-spesifisitas sama dengan demo', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('@custom-variant dark (&:is(.dark *));')
        ->and($css)->not->toContain('&:where(.dark, .dark *)');
});

it('memuat override warna gelap untuk palet brand dan coffee', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    preg_match('/\.dark\s*\{(.*?)\n\}/s', $css, $m);
    $dark = $m[1] ?? '';

    expect($dark)->toContain('--color-brand-50: #f4f4f5')
        ->and($dark)->toContain('--color-coffee-200: #30353b')
        ->and($dark)->toContain('--color-primary: #c49a72');
});
