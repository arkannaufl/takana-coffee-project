@props([
    'id',
    'title',
    'description' => '',
    'maxWidth' => 'max-w-2xl',
    'padding' => 'p-6 sm:p-8',
    'headerPadding' => 'pe-10',
    'closeTop' => 'top-5',
    'closeRight' => 'right-5',
    'autoOpen' => false,
])

@php
    // Footer dipisah dari area gulir supaya tombol aksi (Simpan/Batal) selalu
    // terlihat di layar pendek, tidak ikut tergulir bersama isi form.
    $footerHtml = isset($footer) ? trim((string) $footer) : '';
@endphp

<div data-modal="{{ $id }}" @if ($autoOpen) data-modal-auto-open @endif class="fixed inset-0 z-99999 hidden items-center justify-center overflow-y-auto p-4 sm:p-5">
    <div data-modal-backdrop="{{ $id }}" class="fixed inset-0 bg-gray-400/50 backdrop-blur-sm dark:bg-black/80"></div>
    <div data-modal-dialog="{{ $id }}" {{ $attributes->merge(['class' => "relative z-10 flex max-h-[90vh] w-full {$maxWidth} flex-col overflow-hidden rounded-3xl bg-white dark:bg-gray-900"]) }}>
        <button type="button" data-modal-close="{{ $id }}"
                class="absolute {{ $closeTop }} {{ $closeRight }} z-20 flex size-9 items-center justify-center rounded-full bg-gray-100 text-gray-400 transition-all hover:bg-gray-200 hover:text-gray-600 active:translate-y-px dark:bg-white/5 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-gray-300"
                aria-label="Tutup">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </button>
        <div class="no-scrollbar flex-1 overflow-y-auto {{ $padding }}">
            <div class="{{ $headerPadding }}">
                <h3 data-modal-title class="text-xl font-semibold text-gray-800 sm:text-2xl dark:text-white/90">{{ $title }}</h3>
                @if ($description !== '')
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $description }}</p>
                @endif
            </div>
            {{ $slot }}
        </div>
        @if ($footerHtml !== '')
            <div data-modal-footer class="shrink-0 border-t border-coffee-200 bg-white px-6 py-4 shadow-[0_-12px_20px_-16px_rgba(29,20,16,0.35)] dark:border-gray-800 dark:bg-gray-900">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
