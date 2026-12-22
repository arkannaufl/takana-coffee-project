@extends('layouts.app')

@section('title', 'Audit 12 Bulan | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Audit 12 Bulan'],
    ]])

    @php
        $exportMonthlyQuery = array_filter([
            'subject' => 'audit_monthly',
            'period_end' => $filters['period_end'],
            'cash_account_id' => $filters['cash_account_id'],
        ], fn ($value) => $value !== null && $value !== '');

        $exportCategoryQuery = array_filter([
            'subject' => 'audit_categories',
            'period_end' => $filters['period_end'],
            'cash_account_id' => $filters['cash_account_id'],
        ], fn ($value) => $value !== null && $value !== '');

        // Tiga laporan dianggap cocok hanya bila arus kas dan laba rugi
        // menghasilkan angka yang sama dengan total audit.
        $cocok = $consistency['cash_flow']['masuk'] === $totals['masuk']
            && $consistency['cash_flow']['keluar'] === $totals['keluar']
            && $consistency['profit_loss']['net'] === $totals['net'];
    @endphp

    <div class="space-y-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Audit 12 Bulan</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Hanya transaksi final. Draft penerimaan barang ditampilkan terpisah dan tidak masuk angka.
                        Periode: {{ $window['label'] }}.
                    </p>
                </div>
                @can('cash.auditExport')
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('exports.download', $exportMonthlyQuery) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Export Bulanan</a>
                        <a href="{{ route('exports.download', $exportCategoryQuery) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Export Kategori</a>
                    </div>
                @endcan
            </div>

            <form method="GET" action="{{ route('cash.audit') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="period_end" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Bulan Akhir</label>
                    <input id="period_end" name="period_end" type="month" value="{{ $filters['period_end'] }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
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
                    <a href="{{ route('cash.audit') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
                </div>
            </form>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl bg-green-50 px-4 py-3 dark:bg-green-500/10">
                    <p class="text-xs text-green-700 dark:text-green-400">Kas Masuk 12 Bulan</p>
                    <p class="text-lg font-semibold text-green-700 dark:text-green-400">Rp {{ number_format((float) $totals['masuk'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-red-50 px-4 py-3 dark:bg-red-500/10">
                    <p class="text-xs text-red-700 dark:text-red-400">Kas Keluar 12 Bulan</p>
                    <p class="text-lg font-semibold text-red-700 dark:text-red-400">Rp {{ number_format((float) $totals['keluar'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-brand-50 px-4 py-3 dark:bg-brand-500/10">
                    <p class="text-xs text-brand-700 dark:text-brand-400">Laba Bersih 12 Bulan</p>
                    <p class="text-lg font-semibold text-brand-700 dark:text-brand-400">Rp {{ number_format((float) $totals['net'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-gray-100 px-4 py-3 dark:bg-gray-800">
                    <p class="text-xs text-gray-700 dark:text-gray-300">Saldo Kas Akhir</p>
                    <p class="text-lg font-semibold text-gray-800 dark:text-white/90">Rp {{ number_format((float) $totals['saldo_akhir'], 0, ',', '.') }}</p>
                </div>
            </div>

            @if ($drafts['count'] > 0)
                <div class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-400">
                    <p>
                        <span class="font-semibold">{{ $drafts['count'] }} draft</span> senilai
                        Rp {{ number_format((float) $drafts['total'], 0, ',', '.') }} belum dikonfirmasi dan tidak dihitung di laporan ini.
                    </p>
                    @can('cash.confirm')
                        <a href="{{ route('cash.drafts.index') }}" class="mt-1 inline-block font-medium underline">Buka daftar draft</a>
                    @endcan
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
            <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-white/90">Masuk, Keluar, dan Laba Bersih per Bulan</h4>
            <div data-cash-chart="audit" data-height="340" data-series="{{ json_encode($chartSeries) }}"></div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
            <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-white/90">Rekap Bulanan</h4>
            <div class="overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Bulan</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Kas Masuk</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Kas Keluar</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Laba Bersih</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Saldo Akhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                        @foreach ($rows as $row)
                            <tr>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $row['label'] }}</td>
                                <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $row['masuk'], 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $row['keluar'], 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right text-sm font-medium text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $row['net'], 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $row['saldo_akhir'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <td class="px-4 py-2 text-sm font-semibold text-gray-800 dark:text-gray-200">Total</td>
                            <td class="px-4 py-2 text-right text-sm font-semibold text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $totals['masuk'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right text-sm font-semibold text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $totals['keluar'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right text-sm font-semibold text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $totals['net'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right text-sm font-semibold text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $totals['saldo_akhir'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p class="mt-3 rounded-lg px-3 py-2 text-sm {{ $cocok ? 'bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-400' : 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400' }}">
                {{ $cocok ? 'Cocok dengan Arus Kas dan Laba Rugi untuk periode yang sama.' : 'Tidak cocok dengan Arus Kas atau Laba Rugi — periksa filter dan data.' }}
            </p>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
                <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-white/90">Pengeluaran per Kategori</h4>
                @if ($byCategory === [])
                    <p class="text-gray-500">Belum ada pengeluaran final pada periode ini.</p>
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
                                @foreach ($byCategory as $category)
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

            <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
                <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-white/90">Saldo per Akun</h4>
                @if ($byAccount === [])
                    <p class="text-gray-500">Belum ada akun kas aktif.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full table-auto border-collapse">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Akun</th>
                                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Saldo Awal</th>
                                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Masuk</th>
                                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Keluar</th>
                                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Saldo Akhir</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                                @foreach ($byAccount as $account)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $account['name'] }}</td>
                                        <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $account['saldo_awal'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $account['masuk'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $account['keluar'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-right text-sm font-medium text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $account['saldo_akhir'], 0, ',', '.') }}</td>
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
