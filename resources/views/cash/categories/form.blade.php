@extends('layouts.app')

@section('title', ($category->exists ? 'Ubah' : 'Tambah') . ' Kategori Pengeluaran | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $category->exists ? 'Ubah' : 'Tambah' }} Kategori Pengeluaran</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Kode kategori dipakai pada rekap laporan, jadi harus unik.</p>
        </div>

        @if ($category->exists && $category->is_system)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                Kategori sistem: kode dan status aktif tidak dapat diubah, hanya nama yang boleh diperbarui.
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-ui.card>
            <form method="POST" action="{{ $category->exists ? route('cash.categories.update', $category) : route('cash.categories.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($category->exists)
                    @method('PUT')
                @endif

                <x-ui.form-input id="code" name="code" label="Kode" :value="old('code', $category->code)" placeholder="1.3" :required="true" />
                <x-ui.form-input id="name" name="name" label="Nama kategori" :value="old('name', $category->name)" :required="true" />

                @if ($category->exists && $category->is_system)
                    <input type="hidden" name="is_active" value="1">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Kategori sistem selalu aktif.</p>
                @else
                    <label class="flex min-h-11 items-center gap-3">
                        <input id="is_active" name="is_active" type="checkbox" value="1"
                               @checked(old('is_active', $category->exists ? $category->is_active : true))
                               class="size-5 rounded border-coffee-200 text-brand-600 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Kategori aktif</span>
                    </label>
                @endif

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                        Simpan
                    </button>
                    <a href="{{ route('cash.categories.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">
                        Batal
                    </a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
