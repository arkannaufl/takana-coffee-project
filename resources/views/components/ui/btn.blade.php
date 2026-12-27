@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'submit',
    'size' => 'md',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg text-sm font-medium transition-colors focus:outline-hidden focus-visible:ring-3 focus-visible:ring-brand-500/20 disabled:cursor-not-allowed disabled:opacity-50';

    $variants = [
        // Tombol utama demo: brand-500 terang, brand-300 hanya untuk mode gelap.
        'primary' => 'bg-brand-500 text-white shadow-theme-xs hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400',
        'secondary' => 'border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white',
        // Tombol outline lain (modal Batal, kembali, export) memakai palet yang sama
        // supaya seluruh tombol sekunder seragam.
        'danger' => 'bg-red-500 text-white shadow-theme-xs hover:bg-red-600 dark:bg-red-500/90 dark:hover:bg-red-500',
        'ghost' => 'text-gray-600 hover:bg-coffee-100 dark:text-gray-300 dark:hover:bg-gray-800',
    ];

    $sizes = [
        'sm' => 'px-3 py-2',
        'md' => 'px-4 py-2.5',
        'lg' => 'px-5 py-3',
    ];

    // Target sentuh minimal 44px di HP (PRD §7).
    $classes = trim("{$base} {$variants[$variant]} {$sizes[$size]} min-h-11");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
