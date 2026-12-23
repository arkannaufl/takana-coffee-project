@extends('layouts.app')

@section('title', 'SOP & Resep | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'SOP & Resep'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">SOP & Resep</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Dokumen standar operasional dan resep. Kelola hanya oleh manager operasional.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('export', \App\Models\SopDocument::class)
                    <a href="{{ route('exports.download', array_filter(['subject' => 'sop'] + $filters, fn ($value) => $value !== '')) }}"
                       class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                        Export XLSX
                    </a>
                @endcan

                @can('create', \App\Models\SopDocument::class)
                    <a href="{{ route('sop.create') }}" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">
                        Tambah Dokumen
                    </a>
                @endcan
            </div>
        </div>

        @if (session('status'))
            <p class="mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        <form method="GET" class="mt-4 flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="q">Cari judul</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Judul dokumen"
                       class="h-10 rounded-lg border border-gray-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="category">Kategori</label>
                <select id="category" name="category" class="h-10 rounded-lg border border-gray-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="" @selected($filters['category'] === '')>Semua</option>
                    @foreach (\App\Enums\SopCategory::cases() as $category)
                        <option value="{{ $category->value }}" @selected($filters['category'] === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="status">Status</label>
                <select id="status" name="status" class="h-10 rounded-lg border border-gray-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="" @selected($filters['status'] === '')>Aktif</option>
                    <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
                    <option value="semua" @selected($filters['status'] === 'semua')>Semua</option>
                </select>
            </div>
            <button class="h-10 rounded-lg bg-brand-300 px-3 text-sm text-white">Filter</button>
        </form>

        @if ($documents->isEmpty())
            <p class="mt-4 text-gray-500 dark:text-gray-400">Belum ada dokumen.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Judul</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kategori</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Isi</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Status</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Diunggah</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($documents as $document)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="px-4 py-2 font-medium">{{ $document->title }}</td>
                                <td class="px-4 py-2">{{ $document->category->label() }}</td>
                                <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300">{{ $document->contentLabel() }}</td>
                                <td class="px-4 py-2">
                                    @if ($document->is_active)
                                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700 dark:bg-green-500/10 dark:text-green-400">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300">
                                    {{ $document->uploadedBy?->name ?? '-' }} &middot; {{ $document->created_at?->format('Y-m-d') ?? '-' }}
                                </td>
                                <td class="px-4 py-2 text-right">
                                    <a href="{{ route('sop.show', $document) }}" class="text-sm text-brand-600 hover:underline">Lihat</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $documents->links() }}
        @endif
    </div>
@endsection
