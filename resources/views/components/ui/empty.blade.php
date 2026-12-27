@props([
    'title' => 'Belum ada data',
    'description' => null,
    'icon' => true,
    'height' => 'h-56',
    'ilustrasi' => 'kotak',
])

@php
    // Ilustrasi gaya blok seperti halaman galat. Kalau nama ilustrasi tidak
    // dikenal, pakai "kotak" supaya tidak pernah kosong tanpa gambar.
    $gambar = in_array($ilustrasi, ['kotak', 'kalender', 'berkas', 'kas', 'stok', 'orang'], true)
        ? $ilustrasi
        : 'kotak';
@endphp

<div {{ $attributes->merge(['class' => "flex {$height} flex-col items-center justify-center gap-1 rounded-xl border border-dashed border-coffee-200 bg-coffee-50 px-6 text-center dark:border-gray-600 dark:bg-gray-800"]) }}>
    @if ($icon)
        <span class="flex size-32 items-center justify-center rounded-full border border-coffee-300 bg-coffee-100 dark:border-brand-500/40 dark:bg-brand-500/25">
            @include('partials.ilustrasi.'.$gambar)
        </span>
    @endif

    <p class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-200">{{ $title }}</p>

    @if ($description)
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $description }}</p>
    @endif

    @if (! $slot->isEmpty())
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $slot }}</p>
    @endif

    @isset($action)
        <div class="mt-3">{{ $action }}</div>
    @endisset
</div>
