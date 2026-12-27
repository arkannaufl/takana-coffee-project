@extends('layouts.app')

@section('title', 'Detail Transaksi Kas | Takana Coffee')

@php
    $typeTone = ['masuk' => 'green', 'keluar' => 'red'];
@endphp

@section('content')
    <section class="max-w-4xl space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-start sm:justify-between sm:p-6">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">Transaksi kas</p>
                <h1 class="mt-1 text-lg font-semibold text-gray-800 dark:text-white/90">Detail Transaksi Kas</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ $transaction->date?->format('Y-m-d') }} · {{ $transaction->account?->name ?? '—' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge :tone="$typeTone[$transaction->type->value] ?? 'gray'">{{ $transaction->type->label() }}</x-ui.badge>
                @can('cash.update')
                    @if ($transaction->source_type === null)
                        <x-ui.btn type="button" data-modal-open="ubah-kas-modal" data-url="{{ route('cash.transactions.update', $transaction) }}" data-method="PUT" data-title="Ubah Transaksi Kas">Ubah</x-ui.btn>
                    @endif
                @endcan
                @can('cash.delete')
                    @if ($transaction->source_type === null)
                        <button type="button"
                                data-modal-open="hapus-modal"
                                data-hapus="{{ route('cash.transactions.destroy', $transaction) }}"
                                data-name="Transaksi {{ $transaction->date?->format('d/m/Y') }} · Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}"
                                class="inline-flex h-11 items-center justify-center rounded-lg bg-red-600 px-4 text-sm font-medium text-white transition-colors hover:bg-red-700 dark:bg-red-500 dark:text-white dark:hover:bg-red-600">
                            Hapus
                        </button>
                    @endif
                @endcan
            </div>
        </div>

        <x-ui.card>
            <dl data-card="cash-detail" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">Tanggal</dt>
                    <dd class="mt-1 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->date?->format('Y-m-d') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">Jenis</dt>
                    <dd class="mt-1 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->type->label() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">Akun</dt>
                    <dd class="mt-1 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->account?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">Kategori</dt>
                    <dd class="mt-1 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->expenseCategory?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">Nominal</dt>
                    <dd class="mt-1 text-base font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">Status</dt>
                    <dd class="mt-1 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->status->label() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">Dicatat oleh</dt>
                    <dd class="mt-1 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->creator?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">Dikonfirmasi oleh</dt>
                    <dd class="mt-1 text-sm text-gray-800 dark:text-gray-200">
                        {{ $transaction->confirmer?->name ?? '-' }}
                        @if ($transaction->confirmed_at)
                            <span class="text-gray-600 dark:text-gray-400">({{ $transaction->confirmed_at->format('Y-m-d H:i') }})</span>
                        @endif
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">Catatan</dt>
                    <dd class="mt-1 text-sm text-gray-800 dark:text-gray-200">{{ $transaction->note ?? '-' }}</dd>
                </div>
                @if ($transaction->source_type)
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">Sumber</dt>
                        <dd class="mt-1 text-sm text-gray-800 dark:text-gray-200">{{ class_basename($transaction->source_type) }} #{{ $transaction->source_id }}</dd>
                    </div>
                @endif
            </dl>

            <div class="mt-6 border-t border-coffee-200 pt-4 dark:border-gray-800">
                <a href="{{ route('manager.cash.index') }}" class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-4 text-sm font-medium">
                    Kembali ke daftar
                </a>
            </div>
        </x-ui.card>
    </section>

    @can('cash.delete')
        @if ($transaction->source_type === null)
            <x-ui.delete-modal id="hapus-modal" title="Hapus transaksi ini?" description="Transaksi yang dihapus tidak dapat dikembalikan dan saldo akun ikut menyesuaikan." />
        @endif
    @endcan

    @can('cash.update')
        @if ($transaction->source_type === null)
            <x-ui.form-modal id="ubah-kas-modal" title="Ubah Transaksi Kas" max-width="max-w-2xl" submit-label="Simpan"
                             description="Transaksi manual tersimpan final. Kas keluar wajib punya kategori pengeluaran."
                             :action="route('cash.transactions.update', $transaction)" method="PUT" :auto-open="$errors->any()">
                @include('cash._fields')
            </x-ui.form-modal>
        @endif
    @endcan
@endsection
