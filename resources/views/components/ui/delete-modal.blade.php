@props([
    'id' => 'konfirmasi-hapus',
    'title' => 'Hapus data ini?',
    'description' => 'Data yang sudah dihapus tidak dapat dikembalikan.',
    'confirmLabel' => 'Hapus',
])

{{-- Modal konfirmasi hapus, mengikuti demo: maksud lebar longgar, tombol batal + merah. --}}
<x-ui.modal :id="$id" :title="$title" :description="$description" max-width="max-w-146" padding="p-6 sm:p-10" header-padding="pe-14">
    <p data-delete-target class="mt-3 rounded-lg bg-coffee-50 px-3 py-2 text-sm font-semibold text-gray-800 dark:bg-gray-900 dark:text-gray-200"></p>

    <form method="POST" data-delete-form class="mt-6 flex flex-col-reverse justify-end gap-3 pt-2 sm:flex-row">
        @csrf
        @method('DELETE')
        <button type="button" data-modal-close="{{ $id }}"
                class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-all outline-none select-none hover:bg-gray-50 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3">
            Batal
        </button>
        <button type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition-all outline-none select-none hover:bg-red-700 focus-visible:ring-3 focus-visible:ring-red-500/30 active:translate-y-px">
            {{ $confirmLabel }}
        </button>
    </form>
</x-ui.modal>
