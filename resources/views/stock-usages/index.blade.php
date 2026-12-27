@extends('layouts.app')

@section('title', 'Pemakaian Stok | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Pemakaian Stok</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Catatan barang yang dipakai selama operasional cabang.</p>
            </div>
        </div>

        <x-ui.card :padded="false">
            <form method="GET" data-filter="stock-usages"
                  class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:items-end sm:p-6 {{ auth()->user()->role === 'staf' ? 'sm:grid-cols-[1fr_1fr_auto]' : 'sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]' }}">
                @if (auth()->user()->role !== 'staf')
                    <label class="flex flex-col gap-1.5">
                        <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Cabang</span>
                        <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            <option value="">Semua cabang</option>
                            @foreach ($branches as $branchOption)
                                <option value="{{ $branchOption->id }}" @selected(request('branch_id') == $branchOption->id)>{{ $branchOption->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Dari</span>
                    <div class="relative">
                        <svg class="pointer-events-none absolute inset-y-0 start-3 my-auto z-10 size-5 text-gray-500 dark:text-gray-400"
                             viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path fill-rule="evenodd" clip-rule="evenodd" fill="currentColor"
                                  d="M8 2a.75.75 0 01.75.75v1h6.5v-1a.75.75 0 011.5 0v1h1.75A2.25 2.25 0 0120.75 6v13a2.25 2.25 0 01-2.25 2.25h-13A2.25 2.25 0 013.25 19V6A2.25 2.25 0 015.5 3.75h1.75v-1A.75.75 0 018 2zm0 3.25H5.5a.75.75 0 00-.75.75v2.25h14.5V6a.75.75 0 00-.75-.75H8zm11.25 4.5H4.75V19c0 .414.336.75.75.75h13a.75.75 0 00.75-.75V9.75z" />
                        </svg>
                        <input name="from" type="date" value="{{ request('from') }}"
                               class="h-11 w-full cursor-pointer rounded-lg border border-coffee-200 bg-coffee-50 ps-9 pe-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    </div>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Sampai</span>
                    <div class="relative">
                        <svg class="pointer-events-none absolute inset-y-0 start-3 my-auto z-10 size-5 text-gray-500 dark:text-gray-400"
                             viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path fill-rule="evenodd" clip-rule="evenodd" fill="currentColor"
                                  d="M8 2a.75.75 0 01.75.75v1h6.5v-1a.75.75 0 011.5 0v1h1.75A2.25 2.25 0 0120.75 6v13a2.25 2.25 0 01-2.25 2.25h-13A2.25 2.25 0 013.25 19V6A2.25 2.25 0 015.5 3.75h1.75v-1A.75.75 0 018 2zm0 3.25H5.5a.75.75 0 00-.75.75v2.25h14.5V6a.75.75 0 00-.75-.75H8zm11.25 4.5H4.75V19c0 .414.336.75.75.75h13a.75.75 0 00.75-.75V9.75z" />
                        </svg>
                        <input name="to" type="date" value="{{ request('to') }}"
                               class="h-11 w-full cursor-pointer rounded-lg border border-coffee-200 bg-coffee-50 ps-9 pe-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    </div>
                </label>
                <div class="flex flex-wrap items-center gap-3 xl:justify-end">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('staff.stock-usage.index') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                    <x-ui.btn type="button" data-modal-open="pemakaian-modal" data-url="{{ route('staff.stock-usage.store') }}" data-title="Catat Pemakaian Stok">Catat pemakaian</x-ui.btn>
                    @can('stock.report')
                        <x-ui.export-excel :href="route('exports.download', 'stock_usages')" variant="secondary" />
                    @endcan
                    </div>
            </form>

            @if ($usages->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="stok" title="Belum ada pemakaian stok." description="Catat pemakaian pertama untuk cabang ini." />
                </div>
            @else
                <div data-card="usage-summary" class="grid grid-cols-1 gap-4 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-3">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Pemakaian tampil</p>
                        <p class="mt-2 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">{{ $usages->total() }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Barang tercatat</p>
                        <p class="mt-2 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">{{ $usages->getCollection()->sum('items_count') }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Halaman</p>
                        <p class="mt-2 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">{{ $usages->currentPage() }} / {{ $usages->lastPage() }}</p>
                    </div>
                </div>

                <x-ui.table :headers="['Kode', 'Tanggal', 'Cabang', 'Jumlah barang', 'Dicatat oleh', 'Aksi']">
                    @foreach ($usages as $usage)
                        <tr data-usage-row="{{ $usage->id }}">
                            <td class="table-td font-medium text-gray-800 dark:text-white/90">{{ $usage->code }}</td>
                            <td class="table-td whitespace-nowrap">{{ $usage->usage_date->format('d/m/Y') }}</td>
                            <td class="table-td">{{ $usage->branch?->name ?? '—' }}</td>
                            <td class="table-td table-num tabular-nums">{{ $usage->items_count }}</td>
                            <td class="table-td">{{ $usage->submitter?->name ?? '—' }}</td>
                            <td class="table-td">
                                <a href="{{ route('staff.stock-usage.show', $usage) }}"
                                   class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-3 text-xs font-medium">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$usages" />
            @endif
        </x-ui.card>
    </section>

    @can('create', App\Models\StockUsage::class)
        <x-ui.form-modal id="pemakaian-modal" title="Catat Pemakaian Stok" max-width="max-w-3xl" submit-label="Simpan"
                         description="Stok berkurang saat pemakaian disimpan. Jumlah melebihi stok akan ditolak."
                         :action="route('staff.stock-usage.store')" :auto-open="$errors->any()">
            @include('stock-usages._fields')
        </x-ui.form-modal>
    @endcan
@endsection
