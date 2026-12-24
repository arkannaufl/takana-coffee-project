@extends('layouts.app')

@section('title', ($item->exists ? 'Ubah' : 'Tambah') . ' Barang | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $item->exists ? 'Ubah' : 'Tambah' }} Barang</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Harga satuan dihitung otomatis dari harga kemasan dibagi qty per kemasan.</p>
        </div>

        @include('partials.flash')

        <x-ui.card>
            <form method="POST" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($item->exists)
                    @method('PUT')
                @endif

                @include('items._fields')

                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.btn>Simpan</x-ui.btn>
                    <x-ui.btn :href="route('items.index')" variant="secondary">Batal</x-ui.btn>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
