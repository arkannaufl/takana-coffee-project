@extends('layouts.app')

@section('title', 'Catat Pemakaian Stok | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Pemakaian Stok', 'url' => route('staff.stock-usage.index')],
        ['label' => 'Catat'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Catat Pemakaian Stok</h3>

        @if ($errors->any())
            <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('staff.stock-usage.store') }}" class="mt-4 space-y-4" x-data="{ rows: [{ item_id: '', qty: '' }] }">
            @csrf

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="usage_date">Tanggal pemakaian</label>
                    <input id="usage_date" name="usage_date" type="date" value="{{ old('usage_date', now()->toDateString()) }}" class="w-full rounded-lg border px-3 py-2" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="note">Catatan</label>
                    <input id="note" name="note" type="text" value="{{ old('note') }}" class="w-full rounded-lg border px-3 py-2" placeholder="Opsional">
                </div>
            </div>

            <div class="space-y-3">
                <template x-for="(row, index) in rows" :key="index">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-7">
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Barang</label>
                            <select :name="`items[${index}][item_id]`" x-model="row.item_id" class="w-full rounded-lg border px-3 py-2" required>
                                <option value="">Pilih barang</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->unit->label() }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Jumlah</label>
                            <input :name="`items[${index}][qty]`" x-model="row.qty" type="number" step="0.001" min="0.001" class="w-full rounded-lg border px-3 py-2" required>
                        </div>
                        <div class="flex items-end sm:col-span-2">
                            <button type="button" class="rounded-lg bg-red-100 px-3 py-2 text-sm text-red-700" x-show="rows.length > 1" @click="rows.splice(index, 1)">Hapus</button>
                        </div>
                    </div>
                </template>

                <button type="button" class="rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80" @click="rows.push({ item_id: '', qty: '' })">Tambah barang</button>
            </div>

            <div class="flex items-center gap-2">
                <button class="rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Simpan</button>
                <a href="{{ route('staff.stock-usage.index') }}" class="rounded-lg bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80">Batal</a>
            </div>
        </form>
    </div>
@endsection
