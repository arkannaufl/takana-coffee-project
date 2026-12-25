@extends('layouts.app')

@section('title', 'Stok Cabang | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Stok Cabang</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Saldo stok per cabang dari seluruh pergerakan yang tercatat.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('stock.report')
                    <x-ui.btn :href="route('exports.download', array_filter(['subject' => 'stocks', 'branch_id' => request('branch_id'), 'low' => request('low'), 'q' => request('q')]))" variant="secondary">
                        Export XLSX
                    </x-ui.btn>
                @endcan
                @can('stock.adjust')
                    <button type="button" x-data x-on:click="$dispatch('open-adjustment')"
                            class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                        Penyesuaian stok
                    </button>
                @endcan
            </div>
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

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.card>
                <div data-card="stock-summary">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Baris stok</p>
                    <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90" data-summary="total">{{ $summary['total'] }}</p>
                    <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Kombinasi cabang–barang</p>
                </div>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Barang</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90" data-summary="barang">{{ $summary['barang'] }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Jenis barang bersaldo</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Stok menipis</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-red-700 dark:text-red-300" data-summary="menipis">{{ $summary['menipis'] }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Perlu pengadaan atau transfer</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Nilai stok</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90" data-summary="nilai">Rp {{ number_format($summary['nilai'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Qty × harga beli</p>
                <p class="sr-only" data-summary="aman">{{ $summary['aman'] }}</p>
            </x-ui.card>
        </div>

        <x-ui.card :padded="false">
            <div class="flex flex-col gap-4 border-b border-coffee-200 p-5 dark:border-gray-800">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('stock.index', array_filter(['branch_id' => request('branch_id'), 'q' => request('q')])) }}"
                       class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium {{ request('low') ? 'border border-coffee-200 text-gray-600 dark:border-gray-700 dark:text-gray-300' : 'bg-brand-500 text-white dark:bg-brand-300 dark:text-brand-950' }}">
                        Semua ({{ $summary['total'] }})
                    </a>
                    <a href="{{ route('stock.index', array_filter(['branch_id' => request('branch_id'), 'q' => request('q'), 'low' => 1])) }}" data-tab="low"
                       class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium {{ request('low') ? 'bg-red-500 text-white dark:bg-red-400 dark:text-red-950' : 'border border-coffee-200 text-gray-600 dark:border-gray-700 dark:text-gray-300' }}">
                        Menipis ({{ $summary['menipis'] }})
                    </a>
                </div>

                <form method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-4 lg:items-end">
                    @if (request('low'))
                        <input type="hidden" name="low" value="1">
                    @endif
                    <label class="flex flex-col gap-1.5">
                        <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Cabang</span>
                        <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            <option value="">Semua cabang</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="flex flex-col gap-1.5 sm:col-span-2">
                        <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Cari barang</span>
                        <input name="q" type="text" value="{{ request('q') }}" placeholder="Nama barang"
                               class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    </label>
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                        Saring
                    </button>
                </form>
            </div>

            @if ($rows->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Belum ada pergerakan stok." description="Stok muncul setelah ada penerimaan, pemakaian, atau penyesuaian." />
                </div>
            @else
                <x-ui.table :headers="['Cabang', 'Barang', 'Qty', 'Stok minimal', 'Status']">
                    @foreach ($rows as $row)
                        @php
                            $qty = (float) $row->qty;
                            $min = (float) $row->effective_min_stock;
                            $menipis = $qty < $min;
                        @endphp
                        <tr>
                            <td class="table-td">{{ $row->branch_name }}</td>
                            <td class="table-td">
                                <p class="font-medium text-gray-800 dark:text-white/90">{{ $row->item_name }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">{{ $row->item_unit }}</p>
                            </td>
                            <td class="table-td table-num tabular-nums">{{ number_format($qty, 3, ',', '.') }}</td>
                            <td class="table-td table-num tabular-nums">{{ number_format($min, 3, ',', '.') }}</td>
                            <td class="table-td">
                                @if ($menipis)
                                    <x-ui.badge tone="red" data-status="menipis">Menipis</x-ui.badge>
                                @else
                                    <x-ui.badge tone="green" data-status="aman">Aman</x-ui.badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$rows" />
            @endif
        </x-ui.card>
    </section>

    @can('stock.adjust')
        <div x-data="{ open: false }" x-on:open-adjustment.window="open = true">
            <div x-show="open" x-cloak data-modal="stock-adjustment" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4">
                <div class="w-full max-w-lg rounded-2xl border border-coffee-200 bg-white p-5 dark:border-gray-700 dark:bg-coffee-card" x-on:click.outside="open = false">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">Penyesuaian stok</h2>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Alasan wajib diisi minimal 10 karakter.</p>
                        </div>
                        <button type="button" x-on:click="open = false" class="text-sm font-medium text-gray-500 hover:text-gray-700 dark:text-gray-400">Tutup</button>
                    </div>

                    <form method="POST" action="{{ route('stock.adjustments.store') }}" class="mt-4 flex flex-col gap-4">
                        @csrf
                        <x-ui.select id="adj_branch" name="branch_id" label="Cabang" :required="true"
                                     :options="$branches->pluck('name', 'id')->all()" placeholder="Pilih cabang" />
                        <x-ui.select id="adj_item" name="item_id" label="Barang" :required="true"
                                     :options="\App\Models\Item::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all()" placeholder="Pilih barang" />
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-ui.select id="adj_direction" name="direction" label="Arah" :required="true"
                                         :options="['tambah' => 'Tambah', 'kurang' => 'Kurangi']" />
                            <x-ui.form-input id="adj_qty" name="qty" type="number" label="Jumlah" :required="true" />
                        </div>
                        <div>
                            <label for="adj_note" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Alasan <span class="text-red-500">*</span></label>
                            <textarea id="adj_note" name="note" rows="3" minlength="10" required
                                      placeholder="Contoh: koreksi hasil stock opname mingguan"
                                      class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"></textarea>
                        </div>
                        <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                            Simpan penyesuaian
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection
