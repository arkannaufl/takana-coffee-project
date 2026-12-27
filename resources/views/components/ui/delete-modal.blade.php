@props([
    'id' => 'konfirmasi-hapus',
    'title' => 'Hapus data ini?',
    'description' => 'Data yang sudah dihapus tidak dapat dikembalikan.',
    'confirmLabel' => 'Hapus',
])

@php
    $formId = $id.'-form';
@endphp

{{-- Modal konfirmasi hapus, mengikuti demo: maksud lebar longgar, tombol batal + merah. --}}
<x-ui.modal :id="$id" :title="$title" :description="$description" max-width="max-w-146" padding="p-6 sm:p-10" header-padding="pe-14">
    <p data-delete-target class="mt-3 rounded-lg bg-coffee-50 px-3 py-2 text-sm font-semibold text-gray-800 dark:bg-gray-900 dark:text-gray-200"></p>

    <form id="{{ $formId }}" method="POST" data-delete-form class="mt-6">
        @csrf
        @method('DELETE')
    </form>

    <x-slot:footer>
        <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
            <button type="button" data-modal-close="{{ $id }}"
                    class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-4 py-2.5 text-sm font-medium transition-all outline-none select-none">
                Batal
            </button>
            <button type="submit" form="{{ $formId }}"
                    class="inline-flex items-center justify-center rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition-all outline-none select-none hover:bg-red-700 focus-visible:ring-3 focus-visible:ring-red-500/30 active:translate-y-px">
                {{ $confirmLabel }}
            </button>
        </div>
    </x-slot:footer>
</x-ui.modal>
