@extends('layouts.app')

@section('title', 'Detail Transaksi Kas | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Transaksi Kas', 'url' => route('manager.cash.index')],
        ['label' => 'Detail'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Detail Transaksi Kas</h3>
            <div class="flex items-center gap-2">
                @can('cash.update')
                    @if ($transaction->source_type === null)
                        <a href="{{ route('cash.transactions.edit', $transaction) }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">Ubah</a>
                    @endif
                @endcan
                @can('cash.delete')
                    @if ($transaction->source_type === null)
                        <form method="POST" action="{{ route('cash.transactions.destroy', $transaction) }}" onsubmit="return confirm('Hapus transaksi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center rounded-lg bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-700">Hapus</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>

        @if (session('status'))
            <p class="mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">Tanggal</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $transaction->date?->format('Y-m-d') }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">Jenis</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $transaction->type->label() }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">Akun</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $transaction->account?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">Kategori</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $transaction->expenseCategory?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">Nominal</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">Status</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $transaction->status->label() }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">Dicatat oleh</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $transaction->creator?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">Dikonfirmasi oleh</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">
                    {{ $transaction->confirmer?->name ?? '-' }}
                    @if ($transaction->confirmed_at)
                        <span class="text-gray-500">({{ $transaction->confirmed_at->format('Y-m-d H:i') }})</span>
                    @endif
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs text-gray-500 dark:text-gray-400">Catatan</dt>
                <dd class="text-sm text-gray-800 dark:text-gray-200">{{ $transaction->note ?? '-' }}</dd>
            </div>
            @if ($transaction->source_type)
                <div class="sm:col-span-2">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Sumber</dt>
                    <dd class="text-sm text-gray-800 dark:text-gray-200">{{ class_basename($transaction->source_type) }} #{{ $transaction->source_id }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-6">
            <a href="{{ route('manager.cash.index') }}" class="text-sm text-gray-600 hover:underline">Kembali ke daftar</a>
        </div>
    </div>
@endsection
