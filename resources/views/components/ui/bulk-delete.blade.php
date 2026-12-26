@props([
    'formId',
    'action',
    'label' => 'Hapus yang dipilih',
])

@php
    // Satu modal konfirmasi per halaman; tombolnya disembunyikan sampai ada baris terpilih.
    $modalId = $formId.'-konfirmasi';
@endphp

<button type="button" data-bulk-submit data-bulk-bar hidden data-modal-open="{{ $modalId }}"
        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 text-sm font-medium text-red-600 transition-colors hover:bg-red-100 dark:border-red-400/50 dark:bg-red-500/20 dark:text-red-300 dark:hover:bg-red-500/30">
    <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
        <path d="M6.667 4.167V3.333A1.667 1.667 0 0 1 8.333 1.667h3.334a1.667 1.667 0 0 1 1.666 1.666v.834M3.333 5h13.334m-11.667 0 .833 11.667c.048.68.615 1.208 1.297 1.208h5.74c.682 0 1.249-.528 1.297-1.208L15 5M8.333 8.333v5m3.334-5v5"
              stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <span>{{ $label }}</span>
    <span data-bulk-count class="inline-flex min-w-5 items-center justify-center rounded-full bg-red-100 px-1.5 text-xs dark:bg-red-400/25 dark:text-red-200">0</span>
</button>

<form id="{{ $formId }}" method="POST" action="{{ $action }}" class="hidden">
    @csrf
    @method('DELETE')
</form>

<x-ui.modal :id="$modalId" title="Hapus data yang dipilih?" description="Data yang dipilih akan dihapus dari tabel." max-width="max-w-lg">
    <p class="mt-4 text-sm font-medium text-gray-700 dark:text-gray-300">
        <span data-bulk-modal-count>0</span> data dipilih.
    </p>

    <x-slot:footer>
        <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
            <x-ui.btn type="button" variant="secondary" data-modal-close="{{ $modalId }}">Batal</x-ui.btn>
            <button type="button" data-bulk-confirm
                    class="inline-flex items-center justify-center rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition-all select-none outline-none hover:bg-red-700 focus-visible:ring-3 focus-visible:ring-red-500/30 active:translate-y-px">
                Hapus
            </button>
        </div>
    </x-slot:footer>
</x-ui.modal>
