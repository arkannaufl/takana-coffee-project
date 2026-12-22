@extends('layouts.app')

@section('title', 'Dashboard Admin | Takana Kopi')

@section('content')
    <section class="rounded-2xl border border-coffee-200 bg-coffee-100 p-6 sm:p-7 dark:border-coffee-800 dark:bg-coffee-card">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-800 dark:text-white/90">Dashboard Admin</h1>
        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Ringkasan sistem dan akses admin.</p>
    </section>

    @if ($cashToday !== null)
        <section class="mt-4 rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">Kas Hari Ini</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Hanya transaksi final. Saldo adalah total seluruh akun aktif.</p>
                </div>
                <a href="{{ route('cash.flow') }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Lihat Arus Kas</a>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-green-50 px-4 py-3 dark:bg-green-500/10">
                    <p class="text-xs text-green-700 dark:text-green-400">Kas Masuk</p>
                    <p class="text-lg font-semibold text-green-700 dark:text-green-400">Rp {{ number_format((float) $cashToday['masuk'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-red-50 px-4 py-3 dark:bg-red-500/10">
                    <p class="text-xs text-red-700 dark:text-red-400">Kas Keluar</p>
                    <p class="text-lg font-semibold text-red-700 dark:text-red-400">Rp {{ number_format((float) $cashToday['keluar'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-brand-50 px-4 py-3 dark:bg-brand-500/10">
                    <p class="text-xs text-brand-700 dark:text-brand-400">Saldo Kas</p>
                    <p class="text-lg font-semibold text-brand-700 dark:text-brand-400">Rp {{ number_format((float) $cashToday['saldo'], 0, ',', '.') }}</p>
                </div>
            </div>
        </section>
    @endif

    <section class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['Pengguna', $userCount], ['Admin', $adminCount], ['Manager', $managerCount], ['Staf', $staffCount]] as [$label, $value])
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white/90">{{ number_format($value, 0, ',', '.') }}</p>
            </div>
        @endforeach
    </section>
@endsection
