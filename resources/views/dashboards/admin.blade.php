@extends('layouts.app')

@section('title', 'Dashboard Admin | Takana Coffee')

@section('content')
    @php
        $maxCount = max(1, collect($attendanceTrend)->max('count'));
        $trendTotal = collect($attendanceTrend)->sum('count');
    @endphp

    <section class="space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-6 dark:border-coffee-800 dark:bg-coffee-card sm:p-7">
            <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">Administrator</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-gray-800 dark:text-white/90">Dashboard Admin</h1>
            <p class="mt-2 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Ringkasan pengguna, cabang, dan kegiatan operasional harian.</p>
        </div>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan sistem">
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Pengguna</p>
                <p class="mt-3 text-title-sm font-semibold text-gray-800 dark:text-white/90" data-metric="users">{{ number_format($userCount, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ $adminCount }} admin · {{ $managerCount }} manager · {{ $staffCount }} staf</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Cabang aktif</p>
                <p class="mt-3 text-title-sm font-semibold text-brand-700 dark:text-brand-300" data-metric="branches">{{ $branchCount }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Cabang yang bisa dipakai operasional</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Presensi hari ini</p>
                <p class="mt-3 text-title-sm font-semibold text-green-700 dark:text-green-300" data-metric="attendance-today">{{ $attendanceToday }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Baris presensi yang tercatat hari ini</p>
            </x-ui.card>
            @if ($cashToday !== null)
                <x-ui.card>
                    <p class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                        Kas hari ini
                        <span class="rounded-full bg-coffee-200 px-2 py-0.5 text-[10px] font-medium uppercase text-gray-600 dark:bg-gray-800 dark:text-gray-300">read-only</span>
                    </p>
                    <p class="mt-3 text-title-sm font-semibold text-gray-800 dark:text-white/90">Rp {{ number_format((float) $cashToday['saldo'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Saldo seluruh akun aktif · hari ini masuk Rp {{ number_format((float) $cashToday['masuk'], 0, ',', '.') }}, keluar Rp {{ number_format((float) $cashToday['keluar'], 0, ',', '.') }}</p>
                </x-ui.card>
            @endif
        </section>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            <x-ui.card class="xl:col-span-2" title="Tren presensi 7 hari" description="Jumlah baris presensi per hari">
                <div data-chart="attendance-trend" class="flex h-48 items-end gap-3">
                    @foreach ($attendanceTrend as $point)
                        @php
                            $height = max(4, (int) round($point['count'] / $maxCount * 100));
                        @endphp
                        <div class="flex flex-1 flex-col items-center gap-2">
                            @if ($point['count'] > 0)
                                <span class="text-xs font-medium text-gray-600 dark:text-gray-300">{{ $point['count'] }}</span>
                            @else
                                <span class="text-xs text-gray-300 dark:text-gray-600" aria-hidden="true">&nbsp;</span>
                            @endif
                            <div class="flex w-full flex-1 items-end">
                                <svg class="w-full" viewBox="0 0 24 100" preserveAspectRatio="none" role="img"
                                     aria-label="{{ $point['label'].' '.$point['date']->format('d/m').': '.$point['count'].' presensi' }}">
                                    <rect data-bar="{{ $point['date']->toDateString() }}" x="0" y="{{ 100 - $height }}" width="24" height="{{ $height }}"
                                          class="fill-brand-400 dark:fill-brand-300" rx="2" />
                                </svg>
                            </div>
                            <span class="text-[11px] text-gray-600 dark:text-gray-400">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                @if ($trendTotal === 0)
                    <p class="mt-4 text-sm text-gray-600 dark:text-gray-400" data-chart-empty="true">Belum ada presensi tercatat dalam tujuh hari terakhir.</p>
                @endif
            </x-ui.card>

            <x-ui.card title="Akses cepat" description="Halaman yang sering dibuka admin">
                <div class="flex flex-col gap-2" data-shortcuts="admin">
                    <a href="{{ route('users.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 text-sm font-medium text-gray-700 transition-colors hover:bg-coffee-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                        Kelola pengguna
                        <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M7.5 4.167 13.333 10 7.5 15.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                    <a href="{{ route('branches.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 text-sm font-medium text-gray-700 transition-colors hover:bg-coffee-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                        Kelola cabang
                        <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M7.5 4.167 13.333 10 7.5 15.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                    <a href="{{ route('activity.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 text-sm font-medium text-gray-700 transition-colors hover:bg-coffee-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                        Log aktivitas
                        <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M7.5 4.167 13.333 10 7.5 15.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                </div>
            </x-ui.card>
        </div>
    </section>
@endsection
