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

        @include('partials.flash')

        <x-ui.card>
            <form method="POST" action="{{ $category->exists ? route('cash.categories.update', $category) : route('cash.categories.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($category->exists)
                    @method('PUT')
                @endif

                @include('cash.categories._fields')

                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.btn>Simpan</x-ui.btn>
                    <x-ui.btn :href="route('cash.categories.index')" variant="secondary">Batal</x-ui.btn>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
