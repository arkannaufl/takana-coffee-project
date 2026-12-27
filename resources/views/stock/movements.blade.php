@extends('layouts.app')

@section('title', 'Pergerakan Stok | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Pergerakan Stok</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Riwayat penerimaan, pemakaian, transfer, dan penyesuaian stok.</p>
            </div>
            <x-ui.stat-inline :count="$movements->total()" label="pergerakan tercatat" icon="item" />
        </div>

        <x-ui.card :padded="false">
            <form method="GET" data-filter="stock-movements"
                  class="grid grid-cols-1 gap-4 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end">
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Cabang</span>
                    <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Barang</span>
                    <select name="item_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua barang</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected(request('item_id') == $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Tipe</span>
                    <select name="type" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua tipe</option>
                        @foreach (\App\Enums\StockMovementType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </label>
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
                    <a href="{{ route('stock.movements') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                    @can('stock.report')
                        <x-ui.export-excel :href="route('exports.download', array_filter(['subject' => 'stock_movements', 'branch_id' => request('branch_id'), 'type' => request('type'), 'from' => request('from'), 'to' => request('to')]))" variant="secondary" />
                    @endcan
                    </div>
            </form>

            @if ($movements->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="stok" title="Belum ada pergerakan stok." description="Ubah filter atau catat penyesuaian terlebih dahulu." />
                </div>
            @else
                <x-ui.table :headers="['Waktu', 'Tipe', 'Cabang', 'Barang', 'Qty', 'Oleh', 'Catatan']">
                    @foreach ($movements as $movement)
                        <tr data-movement-item="{{ $movement->item_id }}">
                            <td class="table-td whitespace-nowrap">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                            <td class="table-td">
                                <x-ui.badge tone="gray">{{ $movement->type->label() }}</x-ui.badge>
                            </td>
                            <td class="table-td">{{ $movement->branch?->name ?? '—' }}</td>
                            <td class="table-td">{{ $movement->item?->name ?? '—' }}</td>
                            <td class="table-td table-num tabular-nums {{ (float) $movement->qty < 0 ? 'text-red-700 dark:text-red-300' : 'text-green-700 dark:text-green-300' }}">
                                {{ rtrim(rtrim(number_format((float) $movement->qty, 3, ',', '.'), '0'), ',') }}
                            </td>
                            <td class="table-td">{{ $movement->user?->name ?? '—' }}</td>
                            <td class="table-td">{{ $movement->note ?? '—' }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$movements" />
            @endif
        </x-ui.card>
    </section>
@endsection
