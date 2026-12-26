@props([
    'title' => null,
    'description' => null,
    'padding' => 'p-5 sm:p-6',
    'padded' => true,
    'tone' => 'coffee',
])

@php
    $surface = $tone === 'white'
        ? 'border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3'
        : 'border-coffee-200 bg-coffee-100 dark:border-coffee-800 dark:bg-coffee-card';
    // Tanpa padding: isi (tabel/pagination) menempel ke tepi kartu seperti demo.
    // overflow-clip memotong latar header tabel & garisnya mengikuti radius
    // kartu, tanpa membuat scroll container baru (position: sticky di
    // kolom aksi dan gulir horizontal tabel tetap bekerja).
    $inner = $padded ? $padding : 'overflow-clip';
@endphp

<section {{ $attributes->merge(['class' => "rounded-2xl border {$surface} {$inner}"]) }}>
    @if ($title || isset($action))
        <div @class(['mb-4 flex flex-wrap items-center justify-between gap-3', 'px-5 pt-5 sm:px-6' => ! $padded])>
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $description }}</p>
                @endif
            </div>
            @isset($action)
                <div class="flex shrink-0 items-center gap-2">{{ $action }}</div>
            @endisset
        </div>
    @endif

    {{ $slot }}
</section>
