@extends('layouts.app')

@section('title', ($item->exists ? 'Ubah' : 'Tambah') . ' Barang | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Master Barang', 'url' => route('items.index')],
        ['label' => $item->exists ? 'Ubah' : 'Tambah'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">
            {{ $item->exists ? 'Ubah' : 'Tambah' }} Barang
        </h3>

        <form method="POST" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" class="space-y-6">
            @csrf
            @if ($item->exists)
                @method('PUT')
            @endif

            <x-ui.form-input id="name" name="name" label="Nama Barang" value="{{ old('name', $item->name) }}" required />

            <div>
                <label for="unit" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Satuan <span class="text-red-500">*</span></label>
                <select id="unit" name="unit" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    @foreach ($units as $unit)
                        <option value="{{ $unit->value }}" @selected(old('unit', $item->unit?->value) === $unit->value)>{{ $unit->label() }}</option>
                    @endforeach
                </select>
            </div>

            <x-ui.form-input id="package_qty" name="package_qty" label="Qty per Kemasan" type="number" step="0.001" value="{{ old('package_qty', $item->package_qty) }}" required />
            <x-ui.form-input id="package_price" name="package_price" label="Harga per Kemasan" type="number" step="0.01" value="{{ old('package_price', $item->package_price) }}" required />
            <x-ui.form-input id="min_stock" name="min_stock" label="Stok Minimal" type="number" step="0.001" value="{{ old('min_stock', $item->min_stock ?? 0) }}" required />
            <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $item->is_active ?? true)" />

            <p class="text-sm text-gray-500">Harga satuan dihitung otomatis dari harga kemasan dibagi qty per kemasan.</p>

            <div class="flex items-center gap-4">
                <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">
                    Simpan
                </button>
                <a href="{{ route('items.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
            </div>
        </form>
    </div>
@endsection
