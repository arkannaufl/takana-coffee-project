@extends('layouts.app')

@section('title', $title.' | Takana Coffee')

@section('content')
    @php
        $shortcuts = match (auth()->user()->division) {
            'keuangan' => [
                ['label' => 'Kas & Bank', 'url' => route('manager.cash.index'), 'ability' => 'cash.report'],
                ['label' => 'Laporan Laba Rugi', 'url' => route('cash.profit-loss'), 'ability' => 'cash.report'],
                ['label' => 'Rekap Presensi', 'url' => route('attendance.report'), 'ability' => 'attendance.report'],
            ],
            'purchasing' => [
                ['label' => 'Pengajuan Pembelian', 'url' => route('purchases.index'), 'ability' => 'purchase.viewAny'],
                ['label' => 'Stok Cabang', 'url' => route('stock.index'), 'ability' => 'stock.viewAny'],
                ['label' => 'Transfer Barang', 'url' => route('transfers.index'), 'ability' => 'transfers.viewAny'],
            ],
            default => [
                ['label' => 'Rekap Presensi', 'url' => route('attendance.report'), 'ability' => 'attendance.report'],
                ['label' => 'Jadwal Shift', 'url' => route('schedules.index'), 'ability' => 'schedule.viewAny'],
                ['label' => 'Persetujuan Cuti', 'url' => route('leaves.approvals'), 'ability' => 'leave.decideAny'],
            ],
        };
    @endphp

    @php
        $cardCount = 3 + ($pendingLeaves !== null ? 1 : 0) + ($cashToday !== null ? 1 : 0);
        $cardGrid = $cardCount >= 4 ? 'sm:grid-cols-2 xl:grid-cols-4' : 'sm:grid-cols-2 xl:grid-cols-3';
    @endphp

    <section class="space-y-6">
        <div class="flex flex-col gap-5 rounded-2xl border border-coffee-200 bg-coffee-100 p-6 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">{{ $divisionLabel }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-gray-800 dark:text-white/90">{{ $title }}</h1>
                <p class="mt-2 max-w-2xl text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
            </div>
            <div class="inline-flex w-fit items-center gap-2 rounded-full border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">
                <span class="size-2 rounded-full bg-brand-500" aria-hidden="true"></span>
                <span>{{ $crossBranch ? 'Semua cabang' : 'Cabang '.$branch?->name }}</span>
            </div>
        </div>

        <section class="grid grid-cols-1 gap-4 {{ $cardGrid }}" aria-label="Ringkasan divisi">
            <x-ui.card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Stok menipis</p>
                        <p class="mt-3 text-title-sm font-semibold text-amber-700 dark:text-amber-300" data-metric="low-stock">{{ $lowStock }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Barang di bawah batas minimum</p>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300" aria-hidden="true">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none"><path d="m3.75 7.5 8.25-3.75 8.25 3.75L12 11.25 3.75 7.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M3.75 7.5v9L12 20.25l8.25-3.75v-9M12 11.25v9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </span>
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Pengajuan menunggu</p>
                        <p class="mt-3 text-title-sm font-semibold text-brand-700 dark:text-brand-300" data-metric="pending-purchases">{{ $pendingPurchases }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Belum diputuskan</p>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300" aria-hidden="true">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none"><path d="M7.5 3.75h6.75L18.75 8.25v11.25a.75.75 0 0 1-.75.75H6a.75.75 0 0 1-.75-.75V4.5a.75.75 0 0 1 .75-.75h1.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M14.25 3.75v4.5h4.5M9 12h6M9 15.75h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </span>
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Presensi hari ini</p>
                        <p class="mt-3 text-title-sm font-semibold text-green-700 dark:text-green-300" data-metric="attendance-today">{{ $attendance['hadir'] + $attendance['terlambat'] }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $attendance['terlambat'] }} terlambat · {{ $attendance['izin'] }} izin · {{ $attendance['alpha'] }} tidak hadir</p>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-300" aria-hidden="true">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none"><path d="M6.75 4.5v3M17.25 4.5v3M4.5 9h15M6 6h12a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 18 20H6a1.5 1.5 0 0 1-1.5-1.5v-11A1.5 1.5 0 0 1 6 6Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /><path d="m8.25 14.25 2.25 2.25 5.25-5.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </span>
                </div>
            </x-ui.card>

            @if ($pendingLeaves !== null)
                <x-ui.card>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Cuti menunggu</p>
                            <p class="mt-3 text-title-sm font-semibold text-brand-700 dark:text-brand-300" data-metric="pending-leaves">{{ $pendingLeaves }}</p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Menunggu persetujuan Anda</p>
                        </div>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none"><path d="M4.5 5.25h15M4.5 5.25v13.5a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5V5.25M8.25 3v4.5M15.75 3v4.5M9 13.5h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </span>
                    </div>
                </x-ui.card>
            @endif

            @if ($cashToday !== null)
                <x-ui.card>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                                Kas hari ini
                                <span class="rounded-full bg-coffee-200 px-2 py-0.5 text-[10px] font-medium uppercase text-gray-600 dark:bg-gray-800 dark:text-gray-300">read-only</span>
                            </p>
                            <p class="mt-3 text-title-sm font-semibold text-gray-800 dark:text-white/90" data-metric="cash-today">
                                Rp {{ number_format($cashToday['saldo'], 0, ',', '.') }}
                            </p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Masuk Rp {{ number_format($cashToday['masuk'], 0, ',', '.') }} · Keluar Rp {{ number_format($cashToday['keluar'], 0, ',', '.') }}</p>
                        </div>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-coffee-200 text-brand-700 dark:bg-brand-700 dark:text-brand-300" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none"><path d="M4.5 8.25h15M4.5 8.25v9.75a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5V8.25M4.5 8.25 6.75 4.5h10.5l2.25 3.75M9.75 12.75h4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </span>
                    </div>
                </x-ui.card>
            @endif
        </section>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            <x-ui.card class="xl:col-span-2" title="Status divisi" description="Pembagian presensi hari ini">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-xl border border-coffee-200 bg-coffee-50 p-4 dark:border-gray-700 dark:bg-gray-900">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Hadir</p>
                        <p class="mt-2 text-lg font-semibold text-green-700 dark:text-green-300">{{ $attendance['hadir'] }}</p>
                    </div>
                    <div class="rounded-xl border border-coffee-200 bg-coffee-50 p-4 dark:border-gray-700 dark:bg-gray-900">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Terlambat</p>
                        <p class="mt-2 text-lg font-semibold text-amber-700 dark:text-amber-300">{{ $attendance['terlambat'] }}</p>
                    </div>
                    <div class="rounded-xl border border-coffee-200 bg-coffee-50 p-4 dark:border-gray-700 dark:bg-gray-900">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Izin</p>
                        <p class="mt-2 text-lg font-semibold text-brand-700 dark:text-brand-300">{{ $attendance['izin'] }}</p>
                    </div>
                    <div class="rounded-xl border border-coffee-200 bg-coffee-50 p-4 dark:border-gray-700 dark:bg-gray-900">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Tidak hadir</p>
                        <p class="mt-2 text-lg font-semibold text-red-700 dark:text-red-300">{{ $attendance['alpha'] }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Pintasan kerja" description="Tautan cepat sesuai divisi">
                <div class="flex flex-col gap-2" data-shortcuts="{{ auth()->user()->division ?? 'operasional' }}">
                    @foreach ($shortcuts as $shortcut)
                        @can($shortcut['ability'])
                            <a href="{{ $shortcut['url'] }}"
                               class="flex items-center justify-between gap-3 rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 text-sm font-medium text-gray-700 transition-colors hover:bg-coffee-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                                {{ $shortcut['label'] }}
                                <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M7.5 4.167 13.333 10 7.5 15.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </a>
                        @endcan
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    </section>
@endsection
