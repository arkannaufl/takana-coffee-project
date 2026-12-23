@extends('layouts.app')

@section('title', 'Buat Pengajuan Pembelian | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Buat Pengajuan Pembelian</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Pengajuan dikirim ke manager purchasing untuk diputuskan per baris barang.</p>
        </div>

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
            <form method="POST" action="{{ route('staff.purchase-requests.store') }}" class="flex flex-col gap-5"
                  x-data="{ rows: [{ item_id: '', qty_requested: '' }] }">
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-ui.select id="branch_id" name="branch_id" label="Cabang" :required="true"
                                 :options="$branches->pluck('name', 'id')->all()"
                                 :selected="old('branch_id', auth()->user()->branch_id)" placeholder="Pilih cabang" />
                    <x-ui.form-input id="needed_at" name="needed_at" type="date" label="Dibutuhkan pada"
                                     :value="old('needed_at', now()->addDays(3)->toDateString())" :required="true" />
                    <x-ui.form-input id="note" name="note" label="Catatan" :value="old('note')" placeholder="Opsional" />
                </div>

                <div class="space-y-3">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-600 dark:text-gray-400">Baris barang</p>

                    <template x-for="(row, index) in rows" :key="index">
                        <div class="grid grid-cols-1 gap-3 rounded-xl border border-coffee-200 p-3 dark:border-gray-700 sm:grid-cols-12 sm:items-end">
                            <div class="sm:col-span-7">
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Barang</label>
                                <select :name="`items[${index}][item_id]`" x-model="row.item_id"
                                        class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300" required>
                                    <option value="">Pilih barang</option>
                                    @foreach ($items as $item)
                                        <option value="{{ $item->id }}">{{ $item->name }} — Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}/{{ $item->unit->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jumlah</label>
                                <input :name="`items[${index}][qty_requested]`" x-model="row.qty_requested" type="number" step="0.001" min="0.001"
                                       class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm tabular-nums text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300" required>
                            </div>
                            <div class="sm:col-span-2">
                                <button type="button" x-show="rows.length > 1" x-on:click="rows.splice(index, 1)"
                                        class="inline-flex h-11 w-full items-center justify-center rounded-lg border border-red-200 px-3 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-500/30 dark:text-red-300 dark:hover:bg-red-500/10">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </template>

                    <button type="button" x-on:click="rows.push({ item_id: '', qty_requested: '' })"
                            class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-4 text-sm font-medium text-gray-700 hover:border-brand-500 hover:text-brand-700 dark:border-gray-700 dark:text-gray-300 dark:hover:text-brand-300">
                        Tambah barang
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                        Kirim pengajuan
                    </button>
                    <a href="{{ route('staff.purchase-requests.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">
                        Batal
                    </a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
