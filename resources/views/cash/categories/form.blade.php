@extends('layouts.app')

@section('title', ($category->exists ? 'Ubah' : 'Tambah') . ' Kategori Pengeluaran | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Kategori Pengeluaran', 'url' => route('cash.categories.index')],
        ['label' => $category->exists ? 'Ubah' : 'Tambah'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="mb-2 text-lg font-semibold text-gray-800 dark:text-white/90">
            {{ $category->exists ? 'Ubah' : 'Tambah' }} Kategori Pengeluaran
        </h3>

        @if ($category->exists && $category->is_system)
            <p class="mb-6 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                Kategori sistem: kode dan status aktif tidak dapat diubah, hanya nama yang boleh diperbarui.
            </p>
        @endif

        <form method="POST" action="{{ $category->exists ? route('cash.categories.update', $category) : route('cash.categories.store') }}" class="space-y-6">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <x-ui.form-input id="code" name="code" label="Kode" value="{{ old('code', $category->code) }}" placeholder="1.3" required />
            <x-ui.form-input id="name" name="name" label="Nama Kategori" value="{{ old('name', $category->name) }}" required />
            @if ($category->exists && $category->is_system)
                <input type="hidden" name="is_active" value="1">
                <p class="text-sm text-gray-600 dark:text-gray-400">Kategori sistem selalu aktif.</p>
            @else
                <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $category->exists ? $category->is_active : true)" />
            @endif

            <div class="flex items-center gap-4">
                <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">
                    Simpan
                </button>
                <a href="{{ route('cash.categories.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
            </div>
        </form>
    </div>
@endsection
