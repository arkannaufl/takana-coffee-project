@extends('layouts.app')

@section('title', 'SOP & Resep | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">SOP &amp; Resep</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Dokumen standar operasional dan resep. Pengelolaan hanya oleh manager operasional.</p>
            </div>
            <x-ui.stat-inline :count="$documents->total()" label="dokumen tersimpan" icon="document" />
        </div>

        <x-ui.card :padded="false">
            <form method="GET" data-filter="sop"
                  class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end sm:p-6">
                <x-ui.form-input id="q" name="q" type="search" label="Cari judul" :value="$filters['q']" placeholder="Judul dokumen" />
                <x-ui.select id="category" name="category" label="Kategori"
                             :options="['' => 'Semua'] + collect(\App\Enums\SopCategory::cases())->mapWithKeys(fn ($category) => [$category->value => $category->label()])->all()"
                             :selected="$filters['category']" />
                <x-ui.select id="status" name="status" label="Status"
                             :options="['' => 'Aktif', 'nonaktif' => 'Nonaktif', 'semua' => 'Semua']"
                             :selected="$filters['status']" />
                <div class="flex flex-wrap items-center gap-3 xl:justify-end">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('sop.index') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                    @can('sop.export')
                        <x-ui.export-excel :href="route('exports.download', array_filter(['subject' => 'sop'] + $filters, fn ($value) => $value !== ''))" variant="secondary" />
                    @endcan
                    @can('sop.create')
                        <x-ui.btn type="button" data-modal-open="sop-modal" data-url="{{ route('sop.store') }}" data-title="Tambah Dokumen">Tambah Dokumen</x-ui.btn>
                    @endcan
                    </div>
            </form>

            @if ($documents->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="berkas" title="Belum ada dokumen." description="Unggah SOP atau resep agar staf punya acuan baku." />
                </div>
            @else
                <x-ui.table :headers="['Judul', 'Kategori', 'Isi', 'Status', 'Diunggah', ['label' => 'Aksi', 'align' => 'right']]">
                    @foreach ($documents as $document)
                        <tr data-sop-row="{{ $document->id }}">
                            <td class="table-td font-medium text-gray-800 dark:text-white/90">{{ $document->title }}</td>
                            <td class="table-td whitespace-nowrap">{{ $document->category->label() }}</td>
                            <td class="table-td text-sm">{{ $document->contentLabel() }}</td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$document->is_active ? 'green' : 'gray'">{{ $document->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                            </td>
                            <td class="table-td whitespace-nowrap text-sm">{{ $document->uploadedBy?->name ?? '-' }} · {{ $document->created_at?->format('d/m/Y') ?? '-' }}</td>
                            <td class="table-td whitespace-nowrap text-right">
                                <a href="{{ route('sop.show', $document) }}" class="-my-2 inline-flex items-center py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Lihat</a>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$documents" />
            @endif
        </x-ui.card>
    </section>

    @can('sop.create')
        <x-ui.form-modal id="sop-modal" title="Tambah Dokumen" max-width="max-w-3xl" submit-label="Simpan"
                         description="Isi teks atau unggah PDF; keduanya boleh berdiri sendiri. Maksimal satu PDF 10 MB."
                         :action="route('sop.store')" :auto-open="$errors->any()">
            @include('sop._fields', ['document' => new App\Models\SopDocument(['is_active' => true])])
        </x-ui.form-modal>
    @endcan
@endsection
