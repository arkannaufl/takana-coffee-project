@props([
    'icon' => 'edit',
    'label' => 'Aksi',
    'href' => null,
    'tone' => 'neutral',
])

@php
    // Tombol aksi baris mengikuti demo: ikon 32 px, hover lembut, tanpa teks.
    $tones = [
        'neutral' => 'text-gray-500 hover:bg-coffee-100 hover:text-brand-600 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-brand-300',
        'danger' => 'text-gray-500 hover:bg-red-50 hover:text-red-500 dark:text-gray-400 dark:hover:bg-red-500/10 dark:hover:text-red-400',
    ];

    $paths = [
        'edit' => '<path d="M12 20h9M16.5 3.5a2.121 2.121 0 013 3L8 18l-4 1 1-4 11.5-11.5z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
        'eye' => '<path d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12 18 18.75 12 18.75 2.25 12 2.25 12z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.5"/>',
        'trash' => '<path d="M6.667 4.167V3.333A1.667 1.667 0 018.333 1.667h3.334a1.667 1.667 0 011.666 1.666v.834M3.333 5h13.334m-11.667 0 .833 11.667c.048.68.615 1.208 1.297 1.208h5.74c.682 0 1.249-.528 1.297-1.208L15 5M8.333 8.333v5m3.334-5v5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
    ];

    $classes = 'inline-flex size-8 items-center justify-center rounded-lg transition-colors focus:outline-hidden focus-visible:ring-3 focus-visible:ring-brand-500/20 '
        .($tones[$tone] ?? $tones['neutral']);
    $viewBox = $icon === 'trash' ? '0 0 20 20' : '0 0 24 24';
@endphp

@if ($href)
    <a href="{{ $href }}" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->merge(['class' => $classes]) }}>
        <svg class="size-5" viewBox="{{ $viewBox }}" fill="none" aria-hidden="true">{!! $paths[$icon] ?? $paths['edit'] !!}</svg>
    </a>
@else
    <button type="button" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->merge(['class' => $classes]) }}>
        <svg class="size-5" viewBox="{{ $viewBox }}" fill="none" aria-hidden="true">{!! $paths[$icon] ?? $paths['edit'] !!}</svg>
    </button>
@endif
