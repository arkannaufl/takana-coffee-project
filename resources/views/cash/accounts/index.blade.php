@extends('layouts.app')

@section('title', 'Akun Kas | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Akun Kas'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Akun Kas</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Saldo berjalan = saldo awal + kas masuk final − kas keluar final.</p>
            </div>
            <div class="flex items-center gap-2">
                @can('expenseCategory.viewAny')
                    <a href="{{ route('cash.categories.index') }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                        Kategori Pengeluaran
                    </a>
                @endcan
                @can('cashAccount.manage')
                    <a href="{{ route('cash.accounts.create') }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">
                        Tambah Akun Kas
                    </a>
                @endcan
                @can('cashAccount.viewAny')
                    <a href="{{ route('exports.download', 'cash_accounts') }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                        Export XLSX
                    </a>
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

        @if ($accounts->isEmpty())
            <p class="mt-4 text-gray-500">Belum ada akun kas.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Nama</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Jenis</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Saldo Awal</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Masuk</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Keluar</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Saldo Berjalan</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Tanggal Saldo Awal</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Aktif</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                        @foreach ($accounts as $account)
                            <tr>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $account->name }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $account->type === 'bank' ? 'Bank' : 'Tunai' }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $account->opening_balance, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) ($balances[$account->id]['masuk'] ?? 0), 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) ($balances[$account->id]['keluar'] ?? 0), 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-sm font-medium text-gray-800 dark:text-gray-200">
                                    @if (isset($balances[$account->id]))
                                        Rp {{ number_format((float) $balances[$account->id]['saldo'], 0, ',', '.') }}
                                    @else
                                        <span class="text-gray-500">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $account->opening_date?->format('Y-m-d') ?? '-' }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $account->is_active ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-2 text-right">
                                    @can('cashAccount.manage')
                                        <a href="{{ route('cash.accounts.edit', $account) }}" class="text-sm text-brand-600 hover:underline">Ubah</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $accounts->links() }}</div>
        @endif
    </div>
@endsection
