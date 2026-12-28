{{--
    Panel presensi staf — markup dan gaya dari demo
    takana-demo-ui/src/partials/main/attendance/self-attendance-panel.html.
    Alur tetap milik Laravel: aksi diproses controller, bukan JS fake-DB.
--}}
@php
    $statusLabel = [
        'hadir' => ['label' => 'Hadir', 'tone' => 'bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-300'],
        'terlambat' => ['label' => 'Terlambat', 'tone' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'],
        'pulang_cepat' => ['label' => 'Pulang cepat', 'tone' => 'bg-brand-100 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300'],
        'alpha' => ['label' => 'Tidak hadir', 'tone' => 'bg-red-100 text-red-700 dark:bg-red-500/10 dark:text-red-300'],
        'cuti' => ['label' => 'Cuti', 'tone' => 'bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300'],
        'izin' => ['label' => 'Izin', 'tone' => 'bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300'],
        'sakit' => ['label' => 'Sakit', 'tone' => 'bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300'],
    ][$attendance->status ?? 'alpha'] ?? ['label' => ucfirst((string) ($attendance->status ?? 'Belum presensi')), 'tone' => 'bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300'];

    $shiftText = $schedule === null
        ? __('ui.staffDashboard.attendance.noShift')
        : $schedule->shift->name.' · '.substr($schedule->shift->start_time, 0, 5).'–'.substr($schedule->shift->end_time, 0, 5);

    $aktif = $openAttendance ?? $attendance;
    $belumPresensi = $attendance === null || $attendance->check_in_at === null;
    $recorded = $belumPresensi
        ? __('ui.staffDashboard.attendance.status.not_started')
        : $attendance->check_in_at->format('H:i').' / '.($attendance->check_out_at?->format('H:i') ?? '—');
@endphp

<article class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ __('ui.staffDashboard.attendance.title') }}</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ ui_text('staffDashboard.attendance.description', ['branch' => $branch?->name ?? '—']) }}
            </p>
        </div>
        @if ($attendance)
            <span class="inline-flex w-fit rounded-full px-3 py-1.5 text-xs font-medium {{ $statusLabel['tone'] }}">{{ $statusLabel['label'] }}</span>
        @endif
    </div>

    <div class="mt-5 grid gap-3 rounded-xl border border-coffee-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900 sm:grid-cols-3">
        <div>
            <p class="text-xs text-gray-600 dark:text-gray-400">{{ __('ui.staffDashboard.attendance.branch') }}</p>
            <p class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ $branch?->name ?? '—' }}</p>
        </div>
        <div>
            <p class="text-xs text-gray-600 dark:text-gray-400">{{ __('ui.staffDashboard.attendance.shift') }}</p>
            <p class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ $shiftText }}</p>
        </div>
        <div>
            <p class="text-xs text-gray-600 dark:text-gray-400">{{ __('ui.staffDashboard.attendance.recordedTime') }}</p>
            <p class="mt-1 text-sm font-medium tabular-nums text-gray-800 dark:text-white/90">{{ $recorded }}</p>
        </div>
    </div>

    @if ($aktif !== null && $aktif->check_out_at === null)
        <div class="mt-5 flex flex-col gap-4 rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-amber-800 dark:text-amber-200">
                    {{ ui_text('staffDashboard.attendance.checkInRecorded', ['time' => $aktif->check_in_at?->format('H:i') ?? '—']) }}
                    · {{ $aktif->work_date->format('d/m/Y') }}
                </p>
                <p class="mt-1 text-xs text-amber-700 dark:text-amber-300">Presensi ini belum di-checkout. Checkout dulu sebelum presensi berikutnya.</p>
            </div>
            <x-ui.btn :href="route('attendance.check-out')">{{ __('ui.staffDashboard.attendance.checkOut') }}</x-ui.btn>
        </div>
    @elseif ($schedule === null)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            {{ __('ui.staffDashboard.attendance.noShift') }}
        </div>
    @elseif ($attendance === null)
        <div class="mt-5" data-attendance-window-open="{{ $windowOpen ? 'true' : 'false' }}" data-opens-at="{{ $opensAt?->toIso8601String() }}">
            @if ($mode === 'index')
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    @if ($windowOpen)
                        <x-ui.btn :href="route('attendance.check-in')">{{ __('ui.staffDashboard.attendance.checkIn') }}</x-ui.btn>
                        <p class="text-xs text-gray-600 dark:text-gray-400">
                            Check-in setelah pukul {{ $startsAt?->format('H:i') }} wajib menyertakan alasan. Batas check-in pukul {{ $lateLimitAt?->format('H:i') }}.
                        </p>
                    @else
                        <p class="w-full rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                            Check-in dibuka tepat saat shift dimulai pukul {{ $startsAt?->format('H:i') ?? '—' }}.
                        </p>
                    @endif
                </div>
            @endif
        </div>
    @else
        <p class="mt-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-200">
            {{ ui_text('staffDashboard.attendance.completed', ['time' => $attendance->check_out_at->format('H:i')]) }}
        </p>
    @endif
</article>
