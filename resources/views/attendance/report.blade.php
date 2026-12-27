@extends('layouts.app')
@section('title', 'Rekap Presensi | Takana Coffee')

@php
    $statusBadge = [
        'hadir' => 'bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-300',
        'terlambat' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
        'pulang_cepat' => 'bg-brand-100 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300',
        'alpha' => 'bg-red-100 text-red-700 dark:bg-red-500/10 dark:text-red-300',
        'cuti' => 'bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        'izin' => 'bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        'sakit' => 'bg-coffee-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    ];
    $statusText = [
        'hadir' => 'Hadir',
        'terlambat' => 'Terlambat',
        'pulang_cepat' => 'Pulang cepat',
        'alpha' => 'Tidak hadir',
        'cuti' => 'Cuti',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
    ];
@endphp

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-5 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ __('ui.attendance.title') }}</h2>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
                    {{ auth()->user()->role === 'manager' ? __('ui.attendance.managerDescription') : __('ui.attendance.staffDescription') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-3 rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-2.5 dark:border-gray-700 dark:bg-gray-900">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-coffee-200 text-brand-700 dark:bg-brand-700 dark:text-brand-300" aria-hidden="true">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none">
                            <path d="M6.75 4.5v3M17.25 4.5v3M4.5 9h15M6 6h12a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 18 20H6a1.5 1.5 0 0 1-1.5-1.5v-11A1.5 1.5 0 0 1 6 6Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-lg font-semibold text-gray-800 dark:text-white/90" data-summary="total">{{ $summary['total'] }}</p>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ __('ui.attendance.recordsInPeriod') }}</p>
                    </div>
                </div>
                <x-ui.btn :href="route('exports.download', 'attendances')" variant="secondary">Unduh Excel</x-ui.btn>
            </div>
        </div>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="{{ __('ui.attendance.metrics.sectionLabel') }}">
            <article class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card">
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('ui.attendance.metrics.present') }}</p>
                <p class="mt-3 text-title-sm font-semibold text-green-700 dark:text-green-300" data-summary="hadir">{{ $summary['hadir'] }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ __('ui.attendance.metrics.presentHint') }}</p>
            </article>
            <article class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card">
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('ui.attendance.metrics.late') }}</p>
                <p class="mt-3 text-title-sm font-semibold text-amber-700 dark:text-amber-300" data-summary="terlambat">{{ $summary['terlambat'] }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ __('ui.attendance.metrics.lateHint') }}</p>
            </article>
            <article class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card">
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('ui.attendance.metrics.leave') }}</p>
                <p class="mt-3 text-title-sm font-semibold text-brand-700 dark:text-brand-300" data-summary="izin">{{ $summary['izin'] }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ __('ui.attendance.metrics.leaveHint') }}</p>
            </article>
            <article class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card">
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('ui.attendance.metrics.absent') }}</p>
                <p class="mt-3 text-title-sm font-semibold text-red-700 dark:text-red-300" data-summary="alpha">{{ $summary['alpha'] }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ __('ui.attendance.metrics.absentHint') }}</p>
            </article>
        </section>

        <x-ui.card :padded="false">
            <form method="GET" action="{{ route('attendance.report') }}" class="grid grid-cols-1 gap-4 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1fr_auto] lg:items-end">
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('ui.attendance.filters.status') }}</span>
                    <select name="status" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">{{ __('ui.attendance.filters.allStatuses') }}</option>
                        @foreach ($statusText as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('ui.attendance.filters.branch') }}</span>
                    <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">{{ __('ui.attendance.filters.allBranches') }}</option>
                        @foreach ($branches as $branchOption)
                            <option value="{{ $branchOption->id }}" @selected((string) request('branch_id') === (string) $branchOption->id)>{{ $branchOption->name }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('ui.attendance.filters.startDate') }}</span>
                    <div class="relative">
                        <svg class="pointer-events-none absolute inset-y-0 start-3 my-auto z-10 size-5 text-gray-500 dark:text-gray-400"
                             viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path fill-rule="evenodd" clip-rule="evenodd" fill="currentColor"
                                  d="M8 2a.75.75 0 01.75.75v1h6.5v-1a.75.75 0 011.5 0v1h1.75A2.25 2.25 0 0120.75 6v13a2.25 2.25 0 01-2.25 2.25h-13A2.25 2.25 0 013.25 19V6A2.25 2.25 0 015.5 3.75h1.75v-1A.75.75 0 018 2zm0 3.25H5.5a.75.75 0 00-.75.75v2.25h14.5V6a.75.75 0 00-.75-.75H8zm11.25 4.5H4.75V19c0 .414.336.75.75.75h13a.75.75 0 00.75-.75V9.75z" />
                        </svg>
                        <input name="from" type="date" value="{{ request('from') }}"
                               class="h-11 w-full cursor-pointer rounded-lg border border-coffee-200 bg-coffee-50 ps-9 pe-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    </div>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('ui.attendance.filters.endDate') }}</span>
                    <div class="relative">
                        <svg class="pointer-events-none absolute inset-y-0 start-3 my-auto z-10 size-5 text-gray-500 dark:text-gray-400"
                             viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path fill-rule="evenodd" clip-rule="evenodd" fill="currentColor"
                                  d="M8 2a.75.75 0 01.75.75v1h6.5v-1a.75.75 0 011.5 0v1h1.75A2.25 2.25 0 0120.75 6v13a2.25 2.25 0 01-2.25 2.25h-13A2.25 2.25 0 013.25 19V6A2.25 2.25 0 015.5 3.75h1.75v-1A.75.75 0 018 2zm0 3.25H5.5a.75.75 0 00-.75.75v2.25h14.5V6a.75.75 0 00-.75-.75H8zm11.25 4.5H4.75V19c0 .414.336.75.75.75h13a.75.75 0 00.75-.75V9.75z" />
                        </svg>
                        <input name="to" type="date" value="{{ request('to') }}"
                               class="h-11 w-full cursor-pointer rounded-lg border border-coffee-200 bg-coffee-50 ps-9 pe-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    </div>
                </label>

                <div class="flex items-center gap-4 sm:col-span-2 sm:justify-end lg:col-span-1 lg:justify-self-end">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                        {{ __('ui.common.filter') }}
                    </button>
                    <a href="{{ route('attendance.report') }}" class="whitespace-nowrap text-sm font-medium text-brand-700 transition-colors hover:text-brand-900 dark:text-brand-300 dark:hover:text-brand-200">
                        {{ __('ui.attendance.actions.resetFilters') }}
                    </a>
                </div>
            </form>

            @if ($attendances->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="kalender" :title="__('ui.attendance.empty')" />
                </div>
            @else
                <x-ui.table :headers="[
                    __('ui.attendance.table.date'),
                    __('ui.attendance.table.employee'),
                    __('ui.attendance.table.branch'),
                    __('ui.attendance.table.shift'),
                    __('ui.attendance.table.checkIn'),
                    __('ui.attendance.table.checkOut'),
                    __('ui.attendance.table.status'),
                    __('ui.attendance.table.selfie'),
                ]">
                    @foreach ($attendances as $attendance)
                        <tr>
                            <td class="table-td whitespace-nowrap">{{ $attendance->work_date->format('d/m/Y') }}</td>
                            <td class="table-td">
                                <p class="font-medium text-gray-800 dark:text-white/90">{{ $attendance->user?->name ?? '—' }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">{{ $attendance->user?->email }}</p>
                            </td>
                            <td class="table-td">{{ $attendance->branch?->name ?? '—' }}</td>
                            <td class="table-td whitespace-nowrap">
                                {{ $attendance->shiftSchedule?->shift?->name ?? '—' }}
                                @if ($attendance->shiftSchedule?->shift)
                                    <span class="block text-xs text-gray-600 dark:text-gray-400">
                                        {{ substr($attendance->shiftSchedule->shift->start_time, 0, 5) }}–{{ substr($attendance->shiftSchedule->shift->end_time, 0, 5) }}
                                    </span>
                                @endif
                            </td>
                            <td class="table-td table-num">{{ $attendance->check_in_at?->format('H:i') ?? '—' }}</td>
                            <td class="table-td table-num">{{ $attendance->check_out_at?->format('H:i') ?? '—' }}</td>
                            <td class="table-td">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusBadge[$attendance->status] ?? $statusBadge['alpha'] }}">
                                    {{ $statusText[$attendance->status] ?? ucfirst($attendance->status) }}
                                </span>
                            </td>
                            <td class="table-td">
                                @if ($attendance->checkInAttachment)
                                    <a href="{{ $attendance->checkInAttachment->url() }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">
                                        <img src="{{ $attendance->checkInAttachment->url() }}"
                                             alt="{{ ui_text('attendance.table.selfieAlt', ['name' => $attendance->user?->name ?? '']) }}"
                                             class="size-10 rounded-lg border border-coffee-200 object-cover dark:border-gray-700"
                                             loading="lazy">
                                        Lihat
                                    </a>
                                @else
                                    <span class="text-sm text-gray-400 dark:text-gray-500" data-selfie="empty">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$attendances" />
            @endif
        </x-ui.card>
    </section>
@endsection
