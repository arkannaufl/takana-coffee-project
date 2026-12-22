@extends('layouts.app')

@section('title', 'Laba Rugi | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Laba Rugi'],
    ]])

    @php
        $exportQuery = array_filter([
            'subject' => 'profit_loss',
            'from' => $filters['from'],
            'to' => $filters['to'],
            'period' => $filters['period'],
        ], fn ($value) => $value !== null && $value !== '');
    @endphp

    <div class="space-y-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Laba Rugi</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Hanya transaksi final. Kas masuk dihitung pendapatan, kas keluar dihitung beban.</p>
                </div>
                @can('cash.profitLoss')
                    <a href="{{ route('exports.download', $exportQuery) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Export XLSX</a>
                @endcan
            </div>

            <form method="GET" action="{{ route('cash.profit-loss') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="from" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Dari</label>
                    <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                </div>
                <div>
                    <label for="to" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Sampai</label>
                    <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                </div>
                <div>
                    <label for="period" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Periode</label>
                    <select id="period" name="period" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="harian" @selected($filters['period'] === 'harian')>Harian</option>
                        <option value="bulanan" @selected($filters['period'] === 'bulanan')>Bulanan</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Filter</button>
                    <a href="{{ route('cash.profit-loss') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
                </div>
            </form>

            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-green-50 px-4 py-3 dark:bg-green-500/10">
                    <p class="text-xs text-green-700 dark:text-green-400">Kas Masuk</p>
                    <p class="text-lg font-semibold text-green-700 dark:text-green-400">Rp {{ number_format((float) $report['income'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-red-50 px-4 py-3 dark:bg-red-500/10">
                    <p class="text-xs text-red-700 dark:text-red-400">Kas Keluar</p>
                    <p class="text-lg font-semibold text-red-700 dark:text-red-400">Rp {{ number_format((float) $report['expense'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-brand-50 px-4 py-3 dark:bg-brand-500/10">
                    <p class="text-xs text-brand-700 dark:text-brand-400">Laba Bersih</p>
                    <p class="text-lg font-semibold text-brand-700 dark:text-brand-400">Rp {{ number_format((float) $report['net'], 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
                <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-white/90">Masuk vs Keluar per Periode</h4>
                <div data-cash-chart="period" data-height="300" data-series="{{ json_encode($periodSeries) }}"></div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
                <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-white/90">Pengeluaran per Kategori</h4>
                <div data-cash-chart="category" data-height="300" data-series="{{ json_encode($categorySeries) }}"></div>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
                <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-white/90">Rincian per Periode</h4>
                @if (empty($report['rows']))
                    <p class="text-gray-500">Belum ada transaksi final pada rentang ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full table-auto border-collapse">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Periode</th>
                                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Kas Masuk</th>
                                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Kas Keluar</th>
                                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Laba Bersih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                                @foreach ($report['rows'] as $row)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $row['label'] }}</td>
                                        <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $row['masuk'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $row['keluar'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-right text-sm font-medium text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $row['net'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
                <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-white/90">Pengeluaran per Kategori</h4>
                @if (empty($report['by_category']))
                    <p class="text-gray-500">Belum ada pengeluaran final pada rentang ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full table-auto border-collapse">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kode</th>
                                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kategori</th>
                                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                                @foreach ($report['by_category'] as $category)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $category['code'] }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $category['name'] }}</td>
                                        <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $category['total'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
