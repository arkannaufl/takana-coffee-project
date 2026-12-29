@props([
    'name',
    'label' => 'Lampiran',
    'description' => null,
    'accept' => 'image/*',
    'multiple' => false,
    'required' => false,
    'capture' => null,
    'existingUrl' => null,
    'existingLabel' => 'Berkas tersimpan',
    'id' => null,
])

@php
    $field = rtrim(str_replace(['[', ']'], '', $name), '[]');
    $inputId = $id ?? 'file-'.str_replace(['[', ']', '_'], '-', $name);
    $hasError = $errors->has($field);
@endphp

<div
    x-data="filePicker({ multiple: {{ $multiple ? 'true' : 'false' }} })"
    x-on:file-picker:sync="sync()"
    @class([
        'rounded-xl border border-dashed bg-coffee-50/70 p-4 dark:bg-gray-900',
        'border-coffee-300 dark:border-gray-700' => ! $hasError,
        'border-red-400 dark:border-red-500' => $hasError,
    ])
>
    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="file"
        accept="{{ $accept }}"
        @if ($multiple) multiple @endif
        @if ($required) required @endif
        @if ($capture) capture="{{ $capture }}" @endif
        x-ref="input"
        x-on:change="onChange($event)"
        class="sr-only"
    >

    {{-- Kosong: ikon + keterangan + tombol pilih. --}}
    <div x-show="items.length === 0" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <span class="mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                    {{ $label }}@if ($required)<span class="text-red-500"> *</span>@endif
                </p>
                @if ($description)
                    <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">{{ $description }}</p>
                @endif
            </div>
        </div>
        <button type="button" x-on:click="pick()"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-brand-500 px-3.5 py-2 text-xs font-medium text-white transition hover:bg-brand-600 focus-visible:ring-3 focus-visible:ring-brand-500/30 dark:bg-brand-500 dark:hover:bg-brand-600">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M3 16.5V18a2.25 2.25 0 002.25 2.25h13.5A2.25 2.25 0 0021 18v-1.5M12 15V3m0 0L7.5 7.5M12 3l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Pilih file
        </button>
    </div>

    {{-- Sudah ada berkas tersimpan sebelumnya (mis. avatar/PDF lama). --}}
    @if ($existingUrl)
        <div x-show="items.length === 0" class="mt-3 flex items-center gap-3 rounded-lg border border-coffee-200 bg-white p-2 dark:border-gray-700 dark:bg-gray-800">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-md bg-coffee-100 text-coffee-700 dark:bg-gray-700 dark:text-coffee-200">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5A3.375 3.375 0 0010.125 2.25H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-medium text-gray-800 dark:text-white/90">{{ $existingLabel }}</p>
                <a href="{{ $existingUrl }}" target="_blank" rel="noopener" class="text-xs text-brand-600 hover:underline dark:text-brand-300">Lihat berkas</a>
            </div>
            <button type="button" x-on:click="pick()"
                    class="shrink-0 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                Ganti
            </button>
        </div>
    @endif

    {{-- Berkas baru dipilih: pratinjau, nama, ukuran, ganti/hapus. --}}
    <div x-show="items.length > 0" x-cloak class="space-y-3">
        <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ $label }}</p>

        <template x-for="(item, index) in items" :key="item.key">
            <div class="flex items-center gap-3 rounded-lg border border-coffee-200 bg-white p-2 dark:border-gray-700 dark:bg-gray-800">
                <template x-if="item.url">
                    <img :src="item.url" alt="Pratinjau berkas" class="size-14 shrink-0 rounded-md border border-coffee-200 object-cover dark:border-gray-700">
                </template>
                <template x-if="!item.url">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-md bg-coffee-100 text-coffee-700 dark:bg-gray-700 dark:text-coffee-200">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5A3.375 3.375 0 0010.125 2.25H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </template>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-gray-800 dark:text-white/90" x-text="item.name"></p>
                    <p class="text-xs text-gray-600 dark:text-gray-400" x-text="item.size"></p>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <button type="button" x-show="!multiple" x-on:click="pick()"
                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                        Ganti
                    </button>
                    <button type="button" x-on:click="remove(index)"
                            class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10">
                        Hapus
                    </button>
                </div>
            </div>
        </template>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" x-show="multiple" x-on:click="pick()"
                    class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                Tambah file
            </button>
            <span class="text-xs text-gray-600 dark:text-gray-400" x-show="multiple">Bisa lebih dari satu berkas.</span>
        </div>
    </div>

    @if ($hasError)
        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $errors->first($field) }}</p>
    @elseif ($description && $multiple)
        <p class="mt-2 text-xs text-gray-600 dark:text-gray-400">{{ $description }}</p>
    @endif
</div>
