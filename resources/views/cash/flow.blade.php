@extends('layouts.app')

@section('title', 'Arus Kas | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Arus Kas'],
    ]])

    @php
        $exportQuery = array_filter([
            'subject' => 'cash_flow',
            'from' => $filters['from'],
            'to' => $filters['to'],
            'cash_account_id' => $filters['cash_account_id'],
        ], fn ($value) => $value !== null && $value !== '');
    @endphp

    <div class="space-y-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Arus Kas Harian</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Hanya transaksi final. Draft penerimaan barang belum masuk laporan.</p>
                </div>
                <a href="{{ route('exports.download', $exportQuery) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Export XLSX</a>
            </div>

            <form method="GET" action="{{ route('cash.flow') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="from" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Dari</label>
                    <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                </div>
                <div>
                    <label for="to" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Sampai</label>
                    <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                </div>
                <div>
                    <label for="cash_account_id" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Akun</label>
                    <select id="cash_account_id" name="cash_account_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">Semua akun</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected($filters['cash_account_id'] === $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Filter</button>
                    <a href="{{ route('cash.flow') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
                </div>
            </form>

            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-green-50 px-4 py-3 dark:bg-green-500/10">
                    <p class="text-xs text-green-700 dark:text-green-400">Total Masuk</p>
                    <p class="text-lg font-semibold text-green-700 dark:text-green-400">Rp {{ number_format((float) $totals['masuk'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-red-50 px-4 py-3 dark:bg-red-500/10">
                    <p class="text-xs text-red-700 dark:text-red-400">Total Keluar</p>
                    <p class="text-lg font-semibold text-red-700 dark:text-red-400">Rp {{ number_format((float) $totals['keluar'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-brand-50 px-4 py-3 dark:bg-brand-500/10">
                    <p class="text-xs text-brand-700 dark:text-brand-400">Saldo Akhir</p>
                    <p class="text-lg font-semibold text-brand-700 dark:text-brand-400">Rp {{ number_format((float) $totals['saldo_akhir'], 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
            @if ($rows->isEmpty())
                <p class="text-gray-500">Belum ada mutasi kas pada rentang ini.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full table-auto border-collapse">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Tanggal</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Akun</th>
                                <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Kas Masuk</th>
                                <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Kas Keluar</th>
                                <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Saldo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $row['date'] }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $row['account']->name }}</td>
                                    <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $row['masuk'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $row['keluar'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right text-sm font-medium text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $row['saldo'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
