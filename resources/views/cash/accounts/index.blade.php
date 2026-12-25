@extends('layouts.app')

@section('title', 'Akun Kas | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Akun Kas</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Saldo berjalan = saldo awal + kas masuk final − kas keluar final.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('expenseCategory.viewAny')
                    <x-ui.btn :href="route('cash.categories.index')" variant="secondary">Kategori Pengeluaran</x-ui.btn>
                @endcan
                @can('cashAccount.manage')
                    <x-ui.btn type="button" data-modal-open="akun-modal" data-url="{{ route('cash.accounts.store') }}" data-title="Tambah Akun Kas">Tambah Akun Kas</x-ui.btn>
                @endcan
                @can('cashAccount.viewAny')
                    <x-ui.export-excel :href="route('exports.download', 'cash_accounts')" variant="secondary" />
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

        <x-ui.card :padded="false">
            @if ($accounts->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Belum ada akun kas." description="Tambahkan akun kas agar transaksi dan laporan bisa dicatat." />
                </div>
            @else
                <x-ui.table :headers="['Nama', 'Jenis', 'Saldo awal', 'Masuk', 'Keluar', 'Saldo berjalan', 'Tanggal saldo awal', 'Aktif', 'Aksi']">
                    @foreach ($accounts as $account)
                        <tr data-account-row="{{ $account->id }}">
                            <td class="table-td font-medium text-gray-800 dark:text-white/90">{{ $account->name }}</td>
                            <td class="table-td whitespace-nowrap">{{ $account->type === 'bank' ? 'Bank' : 'Tunai' }}</td>
                            <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $account->opening_balance, 0, ',', '.') }}</td>
                            <td class="table-td table-num tabular-nums">Rp {{ number_format((float) ($balances[$account->id]['masuk'] ?? 0), 0, ',', '.') }}</td>
                            <td class="table-td table-num tabular-nums">Rp {{ number_format((float) ($balances[$account->id]['keluar'] ?? 0), 0, ',', '.') }}</td>
                            <td class="table-td table-num font-medium tabular-nums">
                                @if (isset($balances[$account->id]))
                                    Rp {{ number_format((float) $balances[$account->id]['saldo'], 0, ',', '.') }}
                                @else
                                    <span class="text-gray-600 dark:text-gray-400">Nonaktif</span>
                                @endif
                            </td>
                            <td class="table-td whitespace-nowrap">{{ $account->opening_date?->format('Y-m-d') ?? '-' }}</td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$account->is_active ? 'green' : 'gray'">{{ $account->is_active ? 'Ya' : 'Tidak' }}</x-ui.badge>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                @can('cashAccount.manage')
                                    <x-ui.icon-action icon="edit" label="Ubah akun {{ $account->name }}"
                                                      data-modal-open="akun-modal"
                                                      data-url="{{ route('cash.accounts.update', $account) }}"
                                                      data-method="PUT"
                                                      data-title="Ubah Akun Kas"
                                                      data-fields="{{ json_encode([
                                                          'name' => $account->name,
                                                          'type' => $account->type,
                                                          'opening_balance' => (string) $account->opening_balance,
                                                          'opening_date' => $account->opening_date?->format('Y-m-d'),
                                                          'is_active' => (bool) $account->is_active,
                                                      ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}" />
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$accounts" />
            @endif
        </x-ui.card>
    </section>

    @can('cashAccount.manage')
        <x-ui.form-modal id="akun-modal" title="Tambah Akun Kas" submit-label="Simpan"
                         description="Saldo awal menjadi titik mulai perhitungan saldo berjalan akun ini."
                         :action="route('cash.accounts.store')" :auto-open="$errors->any()">
            @include('cash.accounts._fields', ['account' => new App\Models\CashAccount])
        </x-ui.form-modal>
    @endcan
@endsection
