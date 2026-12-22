@extends('layouts.app')

@section('title', 'Buat Pengajuan Pembelian | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Pengajuan Pembelian', 'url' => route('staff.purchase-requests.index')],
        ['label' => 'Buat'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Buat Pengajuan Pembelian</h3>

        @if ($errors->any())
            <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('staff.purchase-requests.store') }}" class="mt-4 space-y-4" x-data="{ rows: [{ item_id: '', qty_requested: '' }] }">
            @csrf

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="branch_id">Cabang</label>
                    <select id="branch_id" name="branch_id" class="w-full rounded-lg border px-3 py-2" required>
                        <option value="">Pilih cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id', auth()->user()->branch_id) == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="needed_at">Dibutuhkan pada</label>
                    <input id="needed_at" name="needed_at" type="date" value="{{ old('needed_at', now()->addDays(3)->toDateString()) }}" class="w-full rounded-lg border px-3 py-2" required>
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
                                    <option value="{{ $item->id }}">{{ $item->name }} — Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}/{{ $item->unit->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Jumlah</label>
                            <input :name="`items[${index}][qty_requested]`" x-model="row.qty_requested" type="number" step="0.001" min="0.001" class="w-full rounded-lg border px-3 py-2" required>
                        </div>
                        <div class="flex items-end sm:col-span-2">
                            <button type="button" class="rounded-lg bg-red-100 px-3 py-2 text-sm text-red-700" x-show="rows.length > 1" @click="rows.splice(index, 1)">Hapus</button>
                        </div>
                    </div>
                </template>

                <button type="button" class="rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80" @click="rows.push({ item_id: '', qty_requested: '' })">Tambah barang</button>
            </div>

            <div class="flex items-center gap-2">
                <button class="rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Kirim Pengajuan</button>
                <a href="{{ route('staff.purchase-requests.index') }}" class="rounded-lg bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80">Batal</a>
            </div>
        </form>
    </div>
@endsection
