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

                <x-ui.form-input id="name" name="name" label="Nama barang" :value="old('name', $item->name)" :required="true" />

                <x-ui.select id="unit" name="unit" label="Satuan"
                             :options="collect($units)->mapWithKeys(fn ($unit) => [$unit->value => $unit->label()])->all()"
                             :selected="old('unit', $item->unit?->value)" :required="true" placeholder="Pilih satuan" />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-ui.form-input id="package_qty" name="package_qty" label="Qty per kemasan" type="number" step="0.001" :value="old('package_qty', $item->package_qty)" :required="true" />
                    <x-ui.form-input id="package_price" name="package_price" label="Harga per kemasan" type="number" step="0.01" :value="old('package_price', $item->package_price)" :required="true" />
                </div>

                <x-ui.form-input id="min_stock" name="min_stock" label="Stok minimal" type="number" step="0.001" :value="old('min_stock', $item->min_stock ?? 0)" :required="true" />
                <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $item->is_active ?? true)" />

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Simpan</button>
                    <a href="{{ route('items.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">Batal</a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
