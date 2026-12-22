@extends('layouts.app')

@section('title', 'Transaksi Kas | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Transaksi Kas'],
    ]])

    <div class="space-y-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Transaksi Kas</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Transaksi manual langsung final. Draft dari penerimaan barang dikonfirmasi di halaman pengajuan.</p>
                </div>
                <div class="flex items-center gap-2">
                    @can('cashAccount.viewAny')
                        <a href="{{ route('cash.accounts.index') }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Akun Kas</a>
                    @endcan
                    @can('cash.create')
                        <a href="{{ route('cash.transactions.create') }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">Catat Transaksi</a>
                    @endcan
                    @can('cash.viewAny')
                        <a href="{{ route('exports.download', array_merge(['subject' => 'cash_transactions'], array_filter($filters, fn ($v) => $v !== ''))) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Export XLSX</a>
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

            <form method="GET" action="{{ route('manager.cash.index') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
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
                <div>
                    <label for="type" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Jenis</label>
                    <select id="type" name="type" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">Semua</option>
                        <option value="masuk" @selected($filters['type'] === 'masuk')>Masuk</option>
                        <option value="keluar" @selected($filters['type'] === 'keluar')>Keluar</option>
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Status</label>
                    <select id="status" name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">Semua</option>
                        <option value="final" @selected($filters['status'] === 'final')>Final</option>
                        <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                    </select>
                </div>
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Catatan</label>
                    <input id="q" name="q" type="text" value="{{ $filters['q'] }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                </div>
                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-6">
                    <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Filter</button>
                    <a href="{{ route('manager.cash.index') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
                </div>
            </form>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-green-50 px-4 py-3 dark:bg-green-500/10">
                    <p class="text-xs text-green-700 dark:text-green-400">Total Masuk</p>
                    <p class="text-lg font-semibold text-green-700 dark:text-green-400">Rp {{ number_format($totals['masuk'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-red-50 px-4 py-3 dark:bg-red-500/10">
                    <p class="text-xs text-red-700 dark:text-red-400">Total Keluar</p>
                    <p class="text-lg font-semibold text-red-700 dark:text-red-400">Rp {{ number_format($totals['keluar'], 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
            @if ($transactions->isEmpty())
                <p class="text-gray-500">Belum ada transaksi kas.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full table-auto border-collapse">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Tanggal</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Jenis</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Akun</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kategori</th>
                                <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Jumlah</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Status</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Catatan</th>
                                <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                            @foreach ($transactions as $transaction)
                                <tr>
                                    <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->date?->format('Y-m-d') }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->type->label() }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->account?->name ?? '-' }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->expenseCategory?->name ?? '-' }}</td>
                                    <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->status->label() }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->note ?? '-' }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <div class="flex items-center justify-end gap-3">
                                            <a href="{{ route('cash.transactions.show', $transaction) }}" class="text-sm text-brand-600 hover:underline">Detail</a>
                                            @can('cash.update')
                                                @if ($transaction->source_type === null)
                                                    <a href="{{ route('cash.transactions.edit', $transaction) }}" class="text-sm text-brand-600 hover:underline">Ubah</a>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>
@endsection
