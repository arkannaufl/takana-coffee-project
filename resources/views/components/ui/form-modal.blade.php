@props([
    'id',
    'title',
    'description' => '',
    'action' => null,
    'method' => 'POST',
    'submitLabel' => 'Simpan',
    'maxWidth' => 'max-w-2xl',
    'autoOpen' => false,
])

@php
    // Tombol aksi ditaruh di slot footer modal dan dihubungkan lewat atribut form
    // supaya tetap mengirim form walau posisinya di luar elemen <form>.
    $formId = $id.'-form';
@endphp

<x-ui.modal :id="$id" :title="$title" :description="$description" :max-width="$maxWidth" :auto-open="$autoOpen">
    <form id="{{ $formId }}" method="POST" action="{{ $action }}" data-form-modal enctype="multipart/form-data" class="mt-5 flex flex-col gap-5">
        @csrf
        {{-- Nilai diisi JS: PUT saat tombol ubah, kosong (=POST) saat tambah. --}}
        <input type="hidden" name="_method" value="{{ $method === 'POST' ? '' : $method }}" data-modal-method>

        {{ $slot }}
    </form>

    <x-slot:footer>
        <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
            <button type="button" data-modal-close="{{ $id }}"
                    class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-4 py-2.5 text-sm font-medium transition-all outline-none select-none">
                Batal
            </button>
            <button type="submit" form="{{ $formId }}"
                    class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition-all outline-none select-none hover:bg-brand-600 active:translate-y-px">
                {{ $submitLabel }}
            </button>
        </div>
    </x-slot:footer>
</x-ui.modal>
