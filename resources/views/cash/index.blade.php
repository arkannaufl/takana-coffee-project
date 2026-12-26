@extends('layouts.app')

@section('title', 'Transaksi Kas | Takana Coffee')

@php
    $typeTone = ['masuk' => 'green', 'keluar' => 'red'];
@endphp

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Transaksi Kas</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Transaksi manual langsung final. Draft dari penerimaan barang dikonfirmasi di halaman pengajuan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.stat-inline :count="$transactions->total()" label="transaksi tercatat" icon="cash" />
                @can('cashAccount.viewAny')
                    <x-ui.btn :href="route('cash.accounts.index')" variant="secondary">Akun Kas</x-ui.btn>
                @endcan
                @can('cash.create')
                    <x-ui.btn type="button" data-modal-open="kas-modal" data-url="{{ route('cash.transactions.store') }}" data-title="Catat Transaksi Kas">Catat Transaksi</x-ui.btn>
                @endcan
                @can('cash.viewAny')
                    <x-ui.export-excel :href="route('exports.download', array_merge(['subject' => 'cash_transactions'], array_filter($filters, fn ($v) => $v !== '')))" variant="secondary" />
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

        <div data-card="cash-totals" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Total masuk</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-green-800 dark:text-green-300">Rp {{ number_format($totals['masuk'], 0, ',', '.') }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Total keluar</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-red-800 dark:text-red-300">Rp {{ number_format($totals['keluar'], 0, ',', '.') }}</p>
            </x-ui.card>
        </div>

        <x-ui.card :padded="false">
            <form method="GET" action="{{ route('manager.cash.index') }}" data-filter="cash-transactions"
                  class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 xl:grid-cols-6 xl:items-end sm:p-6">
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

                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Jenis</span>
                    <select id="type" name="type"
                            class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua</option>
                        <option value="masuk" @selected($filters['type'] === 'masuk')>Masuk</option>
                        <option value="keluar" @selected($filters['type'] === 'keluar')>Keluar</option>
                    </select>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Status</span>
                    <select id="status" name="status"
                            class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua</option>
                        <option value="final" @selected($filters['status'] === 'final')>Final</option>
                        <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                    </select>
                </label>

                <x-ui.form-input id="q" name="q" label="Catatan" :value="$filters['q']" placeholder="Cari catatan" />

                <div class="flex items-center gap-4 sm:col-span-2 xl:col-span-6">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('manager.cash.index') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                </div>
            </form>

            @if ($transactions->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Belum ada transaksi kas." description="Catat transaksi baru atau ubah filter untuk melihat data lain." />
                </div>
            @else
                <x-ui.table :headers="['Tanggal', 'Jenis', 'Akun', 'Kategori', 'Jumlah', 'Status', 'Catatan', ['label' => 'Aksi', 'align' => 'right']]">
                    @foreach ($transactions as $transaction)
                        <tr data-cash-row="{{ $transaction->id }}">
                            <td class="table-td whitespace-nowrap">{{ $transaction->date?->format('Y-m-d') }}</td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$typeTone[$transaction->type->value] ?? 'gray'">{{ $transaction->type->label() }}</x-ui.badge>
                            </td>
                            <td class="table-td">{{ $transaction->account?->name ?? '-' }}</td>
                            <td class="table-td">{{ $transaction->expenseCategory?->name ?? '-' }}</td>
                            <td class="table-td table-num whitespace-nowrap tabular-nums">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</td>
                            <td class="table-td whitespace-nowrap">{{ $transaction->status->label() }}</td>
                            <td class="table-td"><span class="line-clamp-2">{{ $transaction->note ?? '-' }}</span></td>
                            <td class="table-td whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <x-ui.icon-action icon="eye" label="Detail transaksi {{ $transaction->date?->format('d/m/Y') }}"
                                                      :href="route('cash.transactions.show', $transaction)" />
                                    @can('cash.update')
                                        @if ($transaction->source_type === null)
                                            <x-ui.icon-action icon="edit" label="Ubah transaksi {{ $transaction->date?->format('d/m/Y') }}"
                                                              data-modal-open="kas-modal"
                                                              data-url="{{ route('cash.transactions.update', $transaction) }}"
                                                              data-method="PUT"
                                                              data-title="Ubah Transaksi Kas"
                                                              data-fields="{{ json_encode([
                                                                  'date' => $transaction->date?->format('Y-m-d'),
                                                                  'type' => $transaction->type?->value,
                                                                  'cash_account_id' => (string) $transaction->cash_account_id,
                                                                  'expense_category_id' => (string) $transaction->expense_category_id,
                                                                  'amount' => (string) $transaction->amount,
                                                                  'note' => $transaction->note,
                                                              ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}" />
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$transactions" />
            @endif
        </x-ui.card>
    </section>

    <x-ui.form-modal id="kas-modal" title="Catat Transaksi Kas" max-width="max-w-2xl" submit-label="Simpan"
                     description="Transaksi manual tersimpan final. Kas keluar wajib punya kategori pengeluaran."
                     :action="route('cash.transactions.store')" :auto-open="$errors->any()">
        @include('cash._fields', ['transaction' => new App\Models\CashTransaction, 'accounts' => $activeAccounts])
    </x-ui.form-modal>
@endsection
