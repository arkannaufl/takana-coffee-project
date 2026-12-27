@extends('layouts.app')

@section('title', 'Arus Kas | Takana Coffee')

@section('content')
    @php
        $exportQuery = array_filter([
            'subject' => 'cash_flow',
            'from' => $filters['from'],
            'to' => $filters['to'],
            'cash_account_id' => $filters['cash_account_id'],
        ], fn ($value) => $value !== null && $value !== '');
    @endphp

    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Arus Kas Harian</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Hanya transaksi final. Draft penerimaan barang belum masuk laporan.</p>
            </div>
        </div>

        <x-ui.card :padded="false">
            <form method="GET" action="{{ route('cash.flow') }}" data-filter="cash-flow"
                  class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end sm:p-6">
                <x-ui.form-input id="from" name="from" type="date" label="Dari" :value="$filters['from']" />
                <x-ui.form-input id="to" name="to" type="date" label="Sampai" :value="$filters['to']" />
                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Akun</span>
                    <select id="cash_account_id" name="cash_account_id"
                            class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua akun</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected($filters['cash_account_id'] === $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="flex flex-wrap items-center gap-3 xl:justify-end">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('cash.flow') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                    <x-ui.export-excel :href="route('exports.download', $exportQuery)" variant="secondary" />
                    </div>
            </form>

            <div data-card="cash-flow-totals" class="grid grid-cols-1 gap-4 p-5 dark:border-gray-800 sm:grid-cols-3 sm:p-6">
                <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 dark:border-green-500/30 dark:bg-green-500/10">
                    <p class="text-xs font-medium text-green-800 dark:text-green-300">Total Masuk</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-green-800 dark:text-green-300">Rp {{ number_format((float) $totals['masuk'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 dark:border-red-500/30 dark:bg-red-500/10">
                    <p class="text-xs font-medium text-red-800 dark:text-red-300">Total Keluar</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-red-800 dark:text-red-300">Rp {{ number_format((float) $totals['keluar'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 dark:border-coffee-800 dark:bg-coffee-900/30">
                    <p class="text-xs font-medium text-brand-800 dark:text-brand-300">Saldo Akhir</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-brand-800 dark:text-brand-300">Rp {{ number_format((float) $totals['saldo_akhir'], 0, ',', '.') }}</p>
                </div>
            </div>
        </x-ui.card>

        @if ($rows->isEmpty())
            <x-ui.card>
                <x-ui.empty ilustrasi="kas" title="Belum ada mutasi kas pada rentang ini." description="Ubah rentang tanggal atau akun untuk melihat mutasi lain." />
            </x-ui.card>
        @else
            <x-ui.card :padded="false" title="Mutasi kas">
                <x-ui.table :headers="['Tanggal', 'Akun', 'Kas masuk', 'Kas keluar', 'Saldo']">
                    @foreach ($rows as $row)
                        <tr data-flow-row="{{ $loop->index }}">
                            <td class="table-td whitespace-nowrap">{{ $row['date'] }}</td>
                            <td class="table-td">{{ $row['account']->name }}</td>
                            <td class="table-td table-num text-green-800 tabular-nums dark:text-green-300">Rp {{ number_format((float) $row['masuk'], 0, ',', '.') }}</td>
                            <td class="table-td table-num text-red-800 tabular-nums dark:text-red-300">Rp {{ number_format((float) $row['keluar'], 0, ',', '.') }}</td>
                            <td class="table-td table-num font-medium tabular-nums">Rp {{ number_format((float) $row['saldo'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$rows" />
            </x-ui.card>
        @endif
    </section>
@endsection
