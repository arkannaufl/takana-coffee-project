@extends('layouts.app')

@section('title', 'Detail Dokumen | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $document->title }}</h1>
                <x-ui.badge tone="brand">{{ $document->category->label() }}</x-ui.badge>
                <x-ui.badge :tone="$document->is_active ? 'green' : 'gray'">{{ $document->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Diunggah oleh {{ $document->uploadedBy?->name ?? '-' }} · {{ $document->created_at?->format('d/m/Y H:i') ?? '-' }}
            </p>
        </div>

        @if ($document->body)
            <x-ui.card title="Isi dokumen">
                <div class="whitespace-pre-line text-sm leading-relaxed text-gray-700 dark:text-gray-300">{{ $document->body }}</div>
            </x-ui.card>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            <x-ui.btn :href="route('sop.index')" variant="secondary">Kembali</x-ui.btn>

            @if ($document->pdf_path)
                <x-ui.btn :href="route('sop.pdf', $document)" variant="secondary">Unduh PDF</x-ui.btn>
            @endif

            @can('sop.update', $document)
                <x-ui.btn type="button" data-modal-open="ubah-sop-modal" data-url="{{ route('sop.update', $document) }}" data-method="PUT" data-title="Ubah Dokumen">Ubah</x-ui.btn>
            @endcan

            @can('sop.delete', $document)
                <button type="button"
                        data-modal-open="hapus-modal"
                        data-hapus="{{ route('sop.destroy', $document) }}"
                        data-name="{{ $document->title }}"
                        class="inline-flex h-11 items-center justify-center rounded-lg border border-red-200 px-5 text-sm font-medium text-red-700 transition-colors hover:bg-red-50 dark:border-red-500/30 dark:text-red-300 dark:hover:bg-red-500/10">
                    Nonaktifkan
                </button>
            @endcan
        </div>
    </section>

    @can('sop.delete', $document)
        <x-ui.delete-modal id="hapus-modal" title="Nonaktifkan dokumen ini?"
                           description="Dokumen tidak dihapus permanen, hanya dinonaktifkan dari daftar SOP."
                           confirm-label="Nonaktifkan" />
    @endcan
    @can('sop.update', $document)
        <x-ui.form-modal id="ubah-sop-modal" title="Ubah Dokumen" max-width="max-w-3xl" submit-label="Simpan"
                         description="Isi teks atau unggah PDF; keduanya boleh berdiri sendiri. Maksimal satu PDF 10 MB."
                         :action="route('sop.update', $document)" method="PUT" :auto-open="$errors->any()">
            @include('sop._fields')
        </x-ui.form-modal>
    @endcan
@endsection
