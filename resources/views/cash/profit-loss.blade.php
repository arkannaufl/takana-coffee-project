@extends('layouts.app')

@section('title', 'Laba Rugi | Takana Coffee')

@section('content')
    @php
        $exportQuery = array_filter([
            'subject' => 'profit_loss',
            'from' => $filters['from'],
            'to' => $filters['to'],
            'period' => $filters['period'],
        ], fn ($value) => $value !== null && $value !== '');
    @endphp

    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Laba Rugi</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Hanya transaksi final. Kas masuk dihitung pendapatan, kas keluar dihitung beban.</p>
            </div>
        </div>

        <x-ui.card :padded="false">
            <form method="GET" action="{{ route('cash.profit-loss') }}" data-filter="profit-loss"
                  class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end sm:p-6">
                <x-ui.form-input id="from" name="from" type="date" label="Dari" :value="$filters['from']" />
                <x-ui.form-input id="to" name="to" type="date" label="Sampai" :value="$filters['to']" />
                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Periode</span>
                    <select id="period" name="period"
                            class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="harian" @selected($filters['period'] === 'harian')>Harian</option>
                        <option value="bulanan" @selected($filters['period'] === 'bulanan')>Bulanan</option>
                    </select>
                </label>
                <div class="flex flex-wrap items-center gap-3 xl:justify-end">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('cash.profit-loss') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                    @can('cash.profitLoss')
                        <x-ui.export-excel :href="route('exports.download', $exportQuery)" variant="secondary" />
                    @endcan
                    </div>
            </form>

            <div data-card="profit-loss-totals" class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3 sm:p-6">
                <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 dark:border-green-500/30 dark:bg-green-500/10">
                    <p class="text-xs font-medium text-green-800 dark:text-green-300">Kas Masuk</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-green-800 dark:text-green-300">Rp {{ number_format((float) $report['income'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 dark:border-red-500/30 dark:bg-red-500/10">
                    <p class="text-xs font-medium text-red-800 dark:text-red-300">Kas Keluar</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-red-800 dark:text-red-300">Rp {{ number_format((float) $report['expense'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 dark:border-coffee-800 dark:bg-coffee-900/30">
                    <p class="text-xs font-medium text-brand-800 dark:text-brand-300">Laba Bersih</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-brand-800 dark:text-brand-300">Rp {{ number_format((float) $report['net'], 0, ',', '.') }}</p>
                </div>
            </div>
        </x-ui.card>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <x-ui.card title="Masuk vs Keluar per Periode">
                <div data-cash-chart="period" data-height="300" data-series="{{ json_encode($periodSeries) }}"></div>
            </x-ui.card>
            <x-ui.card title="Pengeluaran per Kategori">
                <div data-cash-chart="category" data-height="300" data-series="{{ json_encode($categorySeries) }}"></div>
            </x-ui.card>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <x-ui.card :padded="false" title="Rincian per Periode">
                @if ($periodeTabel->total() === 0)
                    <div class="px-5 pb-5 sm:px-6">
                        <x-ui.empty ilustrasi="kas" title="Belum ada transaksi final pada rentang ini." description="Ubah rentang atau periode lalu saring ulang." />
                    </div>
                @else
                    <x-ui.table :headers="['Periode', 'Kas masuk', 'Kas keluar', 'Laba bersih']">
                        @foreach ($periodeTabel as $row)
                            <tr>
                                <td class="table-td whitespace-nowrap">{{ $row['label'] }}</td>
                                <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row['masuk'], 0, ',', '.') }}</td>
                                <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row['keluar'], 0, ',', '.') }}</td>
                                <td class="table-td table-num font-medium tabular-nums">Rp {{ number_format((float) $row['net'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>

                    <x-ui.pagination :paginator="$periodeTabel" />
                @endif
            </x-ui.card>

            <x-ui.card :padded="false" title="Pengeluaran per Kategori">
                @if ($kategoriTabel->total() === 0)
                    <div class="px-5 pb-5 sm:px-6">
                        <x-ui.empty ilustrasi="kas" title="Belum ada pengeluaran final pada rentang ini." description="Kategori muncul setelah ada kas keluar final." />
                    </div>
                @else
                    <x-ui.table :headers="['Kode', 'Kategori', 'Total']">
                        @foreach ($kategoriTabel as $category)
                            <tr>
                                <td class="table-td whitespace-nowrap tabular-nums">{{ $category['code'] }}</td>
                                <td class="table-td">{{ $category['name'] }}</td>
                                <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $category['total'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>

                    <x-ui.pagination :paginator="$kategoriTabel" />
                @endif
            </x-ui.card>
        </div>
    </section>
@endsection
