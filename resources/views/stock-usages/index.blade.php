@extends('layouts.app')

@section('title', 'Pemakaian Stok | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Pemakaian Stok'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Pemakaian Stok</h3>
            <div class="flex items-center gap-2">
                <a href="{{ route('staff.stock-usage.create') }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">
                    Catat Pemakaian
                </a>
                @can('stock.report')
                    <a href="{{ route('exports.download', 'stock_usages') }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                        Export XLSX
                    </a>
                @endcan
            </div>
        </div>

        @if (session('status'))
            <p class="mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        <form method="GET" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-4">
            @if (auth()->user()->role !== 'staf')
                <select name="branch_id" class="rounded-lg border px-3 py-2">
                    <option value="">Semua cabang</option>
                    @foreach ($branches as $branchOption)
                        <option value="{{ $branchOption->id }}" @selected(request('branch_id') == $branchOption->id)>{{ $branchOption->name }}</option>
                    @endforeach
                </select>
            @endif
            <input name="from" type="date" value="{{ request('from') }}" class="rounded-lg border px-3 py-2">
            <input name="to" type="date" value="{{ request('to') }}" class="rounded-lg border px-3 py-2">
            <button class="rounded-lg bg-brand-300 px-3 py-2 text-sm text-white">Filter</button>
        </form>

        @if ($usages->isEmpty())
            <p class="mt-4 text-gray-500">Belum ada pemakaian stok.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kode</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Tanggal</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Cabang</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Jumlah Barang</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Dicatat oleh</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usages as $usage)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="px-4 py-2 font-medium">{{ $usage->code }}</td>
                                <td class="px-4 py-2">{{ $usage->usage_date->format('Y-m-d') }}</td>
                                <td class="px-4 py-2">{{ $usage->branch?->name ?? '-' }}</td>
                                <td class="px-4 py-2">{{ $usage->items_count }}</td>
                                <td class="px-4 py-2">{{ $usage->submitter?->name ?? '-' }}</td>
                                <td class="px-4 py-2">
                                    <a href="{{ route('staff.stock-usage.show', $usage) }}" class="text-brand-300 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $usages->links() }}
        @endif
    </div>
@endsection
