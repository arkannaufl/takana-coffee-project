@extends('layouts.app')

@section('title', 'Audit 12 Bulan | Takana Coffee')

@section('content')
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

    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Audit 12 Bulan</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
                    Hanya transaksi final. Draft penerimaan barang ditampilkan terpisah dan tidak masuk angka.
                    Periode: {{ $window['label'] }}.
                </p>
            </div>
            @can('cash.auditExport')
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.btn :href="route('exports.download', $exportMonthlyQuery)" variant="secondary">Export Bulanan</x-ui.btn>
                    <x-ui.btn :href="route('exports.download', $exportCategoryQuery)" variant="secondary">Export Kategori</x-ui.btn>
                </div>
            @endcan
        </div>

        @if ($drafts['count'] > 0)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                <p>
                    <span class="font-semibold">{{ $drafts['count'] }} draft</span> senilai
                    Rp {{ number_format((float) $drafts['total'], 0, ',', '.') }} belum dikonfirmasi dan tidak dihitung di laporan ini.
                </p>
                @can('cash.confirm')
                    <a href="{{ route('cash.drafts.index') }}" class="mt-1 inline-block font-medium underline">Buka daftar draft</a>
                @endcan
            </div>
        @endif

        <x-ui.card :padded="false">
            <form method="GET" action="{{ route('cash.audit') }}" data-filter="cash-audit"
                  class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-[1fr_1fr_auto] sm:items-end sm:p-6">
                <div>
                    <x-ui.form-input id="period_end" name="period_end" type="month" label="Bulan akhir" :value="$filters['period_end']" />
                </div>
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
                <div class="flex items-center gap-4 sm:justify-self-end">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('cash.audit') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                </div>
            </form>

            <div data-card="cash-audit-totals" class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 xl:grid-cols-4 sm:p-6">
                <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 dark:border-green-500/30 dark:bg-green-500/10">
                    <p class="text-xs font-medium text-green-800 dark:text-green-300">Kas Masuk 12 Bulan</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-green-800 dark:text-green-300">Rp {{ number_format((float) $totals['masuk'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 dark:border-red-500/30 dark:bg-red-500/10">
                    <p class="text-xs font-medium text-red-800 dark:text-red-300">Kas Keluar 12 Bulan</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-red-800 dark:text-red-300">Rp {{ number_format((float) $totals['keluar'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 dark:border-coffee-800 dark:bg-coffee-900/30">
                    <p class="text-xs font-medium text-brand-800 dark:text-brand-300">Laba Bersih 12 Bulan</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-brand-800 dark:text-brand-300">Rp {{ number_format((float) $totals['net'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-coffee-200 bg-white px-4 py-3 dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-xs font-medium text-gray-700 dark:text-gray-300">Saldo Kas Akhir</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format((float) $totals['saldo_akhir'], 0, ',', '.') }}</p>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Masuk, Keluar, dan Laba Bersih per Bulan">
            <div data-cash-chart="audit" data-height="340" data-series="{{ json_encode($chartSeries) }}"></div>
        </x-ui.card>

        <x-ui.card :padded="false" title="Rekap Bulanan">
            <x-ui.table :headers="['Bulan', 'Kas masuk', 'Kas keluar', 'Laba bersih', 'Saldo akhir']">
                @foreach ($rowsTabel as $row)
                    <tr>
                        <td class="table-td whitespace-nowrap">{{ $row['label'] }}</td>
                        <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row['masuk'], 0, ',', '.') }}</td>
                        <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row['keluar'], 0, ',', '.') }}</td>
                        <td class="table-td table-num font-medium tabular-nums">Rp {{ number_format((float) $row['net'], 0, ',', '.') }}</td>
                        <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row['saldo_akhir'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                @if (! $rowsTabel->hasMorePages())
                    <tr class="border-t-2 border-coffee-200 bg-coffee-50 dark:border-gray-700 dark:bg-gray-800/60">
                        <td class="table-td font-semibold">Total</td>
                    <td class="table-td table-num font-semibold tabular-nums">Rp {{ number_format((float) $totals['masuk'], 0, ',', '.') }}</td>
                    <td class="table-td table-num font-semibold tabular-nums">Rp {{ number_format((float) $totals['keluar'], 0, ',', '.') }}</td>
                    <td class="table-td table-num font-semibold tabular-nums">Rp {{ number_format((float) $totals['net'], 0, ',', '.') }}</td>
                        <td class="table-td table-num font-semibold tabular-nums">Rp {{ number_format((float) $totals['saldo_akhir'], 0, ',', '.') }}</td>
                    </tr>
                @endif
            </x-ui.table>

            <x-ui.pagination :paginator="$rowsTabel" />

            <p class="mx-5 my-4 rounded-lg px-3 py-2 text-sm sm:mx-6 {{ $cocok ? 'bg-green-50 text-green-800 dark:bg-green-500/10 dark:text-green-300' : 'bg-red-50 text-red-800 dark:bg-red-500/10 dark:text-red-300' }}">
                {{ $cocok ? 'Cocok dengan Arus Kas dan Laba Rugi untuk periode yang sama.' : 'Tidak cocok dengan Arus Kas atau Laba Rugi — periksa filter dan data.' }}
            </p>
        </x-ui.card>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <x-ui.card :padded="false" title="Pengeluaran per Kategori">
                @if ($byCategory->total() === 0)
                    <div class="px-5 pb-5 sm:px-6">
                        <x-ui.empty title="Belum ada pengeluaran final pada periode ini." description="Kategori muncul setelah ada kas keluar final." />
                    </div>
                @else
                    <x-ui.table :headers="['Kode', 'Kategori', 'Total']">
                        @foreach ($byCategory as $category)
                            <tr>
                                <td class="table-td whitespace-nowrap tabular-nums">{{ $category['code'] }}</td>
                                <td class="table-td">{{ $category['name'] }}</td>
                                <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $category['total'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>

                    <x-ui.pagination :paginator="$byCategory" />
                @endif
            </x-ui.card>

            <x-ui.card :padded="false" title="Saldo per Akun">
                @if ($byAccount->total() === 0)
                    <div class="px-5 pb-5 sm:px-6">
                        <x-ui.empty title="Belum ada akun kas aktif." description="Tambahkan akun kas agar saldo per akun tampil." />
                    </div>
                @else
                    <x-ui.table :headers="['Akun', 'Saldo awal', 'Masuk', 'Keluar', 'Saldo akhir']">
                        @foreach ($byAccount as $account)
                            <tr>
                                <td class="table-td">{{ $account['name'] }}</td>
                                <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $account['saldo_awal'], 0, ',', '.') }}</td>
                                <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $account['masuk'], 0, ',', '.') }}</td>
                                <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $account['keluar'], 0, ',', '.') }}</td>
                                <td class="table-td table-num font-medium tabular-nums">Rp {{ number_format((float) $account['saldo_akhir'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>

                    <x-ui.pagination :paginator="$byAccount" />
                @endif
            </x-ui.card>
        </div>
    </section>
@endsection
