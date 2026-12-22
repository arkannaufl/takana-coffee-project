@extends('layouts.app')

@section('title', 'Stok Cabang | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Stok Cabang'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Stok Cabang</h3>
            <div class="flex items-center gap-2">
                @can('stock.report')
                    <a href="{{ route('exports.download', array_filter(['subject' => 'stocks', 'branch_id' => request('branch_id'), 'low' => request('low'), 'q' => request('q')])) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                        Export XLSX
                    </a>
                @endcan
                @can('stock.adjust')
                    <button type="button" x-data x-on:click="$dispatch('open-adjustment')" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">
                        Penyesuaian Stok
                    </button>
                @endcan
            </div>
        </div>

        @if (session('status'))
            <p class="mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-4">
            <select name="branch_id" class="rounded-lg border px-3 py-2">
                <option value="">Semua cabang</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
            <input name="q" type="text" value="{{ request('q') }}" placeholder="Cari barang" class="rounded-lg border px-3 py-2">
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                <input type="checkbox" name="low" value="1" @checked(request('low')) class="rounded border-gray-300">
                Hanya di bawah minimal
            </label>
            <button class="rounded-lg bg-brand-300 px-3 py-2 text-sm text-white">Filter</button>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full table-auto border-collapse">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Cabang</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Barang</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Qty</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Stok Minimal</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $qty = (float) $row->qty;
                            $min = (float) $row->effective_min_stock;
                        @endphp
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="px-4 py-2">{{ $row->branch_name }}</td>
                            <td class="px-4 py-2">{{ $row->item_name }}</td>
                            <td class="px-4 py-2">{{ number_format($qty, 3, ',', '.') }}</td>
                            <td class="px-4 py-2">{{ number_format($min, 3, ',', '.') }}</td>
                            <td class="px-4 py-2">
                                @if ($qty < $min)
                                    <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-700">Menipis</span>
                                @else
                                    <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-700">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-4 text-center text-gray-500">Belum ada pergerakan stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $rows->links() }}
    </div>

    @can('stock.adjust')
        <div x-data="{ open: false }" x-on:open-adjustment.window="open = true">
            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-5 dark:bg-gray-900" x-on:click.outside="open = false">
                    <div class="flex items-center justify-between">
                        <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90">Penyesuaian Stok</h4>
                        <button type="button" x-on:click="open = false" class="text-gray-500">Tutup</button>
                    </div>

                    <form method="POST" action="{{ route('stock.adjustments.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="adj_branch">Cabang</label>
                            <select id="adj_branch" name="branch_id" class="w-full rounded-lg border px-3 py-2" required>
                                <option value="">Pilih cabang</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="adj_item">Barang</label>
                            <select id="adj_item" name="item_id" class="w-full rounded-lg border px-3 py-2" required>
                                <option value="">Pilih barang</option>
                                @foreach (\App\Models\Item::query()->where('is_active', true)->orderBy('name')->get() as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="adj_direction">Arah</label>
                                <select id="adj_direction" name="direction" class="w-full rounded-lg border px-3 py-2" required>
                                    <option value="tambah">Tambah</option>
                                    <option value="kurang">Kurang</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="adj_qty">Jumlah</label>
                                <input id="adj_qty" name="qty" type="number" step="0.001" min="0.001" class="w-full rounded-lg border px-3 py-2" required>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="adj_note">Alasan</label>
                            <textarea id="adj_note" name="note" rows="3" minlength="10" class="w-full rounded-lg border px-3 py-2" placeholder="Contoh: koreksi hasil stock opname mingguan" required></textarea>
                        </div>
                        <button class="w-full rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Simpan Penyesuaian</button>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection
