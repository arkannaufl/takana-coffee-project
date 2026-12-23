@extends('layouts.app')

@section('title', 'Dashboard Staf | Takana Coffee')

@section('content')
    @php
        $statusBadge = [
            'hadir' => ['bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-300', 'Hadir'],
            'terlambat' => ['bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300', 'Terlambat'],
            'pulang_cepat' => ['bg-brand-100 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300', 'Pulang cepat'],
            'alpha' => ['bg-red-100 text-red-700 dark:bg-red-500/10 dark:text-red-300', 'Tidak hadir'],
            'cuti' => ['bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300', 'Cuti'],
            'izin' => ['bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300', 'Izin'],
            'sakit' => ['bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300', 'Sakit'],
        ];
        [$badgeClass, $badgeLabel] = $statusBadge[$attendance->status ?? ''] ?? ['bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300', 'Belum check-in'];
    @endphp

    <section class="space-y-6">
        <div class="flex flex-col gap-5 rounded-2xl border border-coffee-200 bg-coffee-100 p-6 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">{{ today()->translatedFormat('l, d F Y') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-gray-800 dark:text-white/90">Dashboard Staf</h1>
                <p class="mt-2 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
                    {{ $greeting }}, {{ str(auth()->user()->name)->before(' ') }}.
                    @if ($schedule?->shift)
                        Shift {{ $schedule->shift->name }} {{ substr($schedule->shift->start_time, 0, 5) }}–{{ substr($schedule->shift->end_time, 0, 5) }} di {{ $schedule->branch?->name }}.
                    @else
                        Belum ada jadwal shift untuk hari ini.
                    @endif
                </p>
            </div>
            <x-ui.btn :href="route('attendance.index')">Buka presensi</x-ui.btn>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <x-ui.card title="Shift hari ini" description="Jadwal yang ditetapkan untuk Anda">
                <div data-card="today-shift">
                    @if ($schedule?->shift)
                        <p class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $schedule->shift->name }}</p>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            {{ substr($schedule->shift->start_time, 0, 5) }}–{{ substr($schedule->shift->end_time, 0, 5) }}
                        </p>
                        <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-coffee-200 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            {{ $schedule->branch?->name }}
                        </p>
                    @else
                        <p class="text-sm text-gray-600 dark:text-gray-400">Belum ada jadwal shift untuk hari ini.</p>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card title="Presensi hari ini" description="Catatan kehadiran Anda">
                <div data-card="today-attendance" class="space-y-3">
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $badgeClass }}">{{ $badgeLabel }}</span>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <p class="text-xs text-gray-600 dark:text-gray-400">Masuk</p>
                            <p class="mt-1 text-sm font-semibold text-gray-800 dark:text-white/90">{{ $attendance?->check_in_at?->format('H:i') ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-600 dark:text-gray-400">Keluar</p>
                            <p class="mt-1 text-sm font-semibold text-gray-800 dark:text-white/90">{{ $attendance?->check_out_at?->format('H:i') ?? '—' }}</p>
                        </div>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Saldo cuti" description="Tahun {{ today()->year }}">
                <div data-card="leave-balance">
                    @if ($remainingDays !== null)
                        <p class="text-title-sm font-semibold text-brand-700 dark:text-brand-300">{{ $remainingDays }} hari</p>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">dari kuota {{ $quotaDays }} hari</p>
                    @else
                        <p class="text-sm text-gray-600 dark:text-gray-400">Saldo cuti belum ditetapkan.</p>
                    @endif

                    @if ($pendingLeave)
                        <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                            Pengajuan cuti {{ $pendingLeave->start_date?->format('d/m') }}–{{ $pendingLeave->end_date?->format('d/m') }} masih menunggu persetujuan.
                        </p>
                    @endif
                </div>
            </x-ui.card>
        </div>

        <x-ui.card title="Pintasan" description="Aktivitas harian Anda">
            <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap" data-shortcuts="staf">
                @can('attendance.viewAny')
                    <a href="{{ route('attendance.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 text-sm font-medium text-gray-700 transition-colors hover:bg-coffee-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 sm:min-w-56">
                        Presensi saya
                        <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M7.5 4.167 13.333 10 7.5 15.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                @endcan
                <a href="{{ route('leaves.create') }}" class="flex items-center justify-between gap-3 rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 text-sm font-medium text-gray-700 transition-colors hover:bg-coffee-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 sm:min-w-56">
                    Ajukan cuti
                    <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M7.5 4.167 13.333 10 7.5 15.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </a>
                <a href="{{ route('leaves.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 text-sm font-medium text-gray-700 transition-colors hover:bg-coffee-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 sm:min-w-56">
                    Riwayat cuti
                    <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M7.5 4.167 13.333 10 7.5 15.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </a>
            </div>
        </x-ui.card>
    </section>
@endsection
