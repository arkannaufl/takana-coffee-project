@extends('layouts.app')

@section('title', 'Kuota Cuti | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">Kuota cuti {{ $year }}</p>
            <h1 class="mt-1 text-lg font-semibold text-gray-800 dark:text-white/90">{{ $target->name }}</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $target->branch?->name ?? 'Tanpa cabang' }}</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui.card>
                <div data-card="leave-quota">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Kuota</p>
                    <p class="mt-3 text-title-sm font-semibold text-gray-800 dark:text-white/90">{{ $balance->quota_days }} hari</p>
                </div>
            </x-ui.card>
            <x-ui.card>
                <div data-card="leave-used">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Terpakai</p>
                    <p class="mt-3 text-title-sm font-semibold text-amber-700 dark:text-amber-300">{{ $balance->used_days }} hari</p>
                </div>
            </x-ui.card>
            <x-ui.card>
                <div data-card="leave-remaining">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Sisa</p>
                    <p class="mt-3 text-title-sm font-semibold text-brand-700 dark:text-brand-300">{{ $balance->remainingDays() }} hari</p>
                </div>
            </x-ui.card>
        </div>

        <p class="text-sm text-gray-600 dark:text-gray-400">Kuota cuti ditetapkan admin atau manager operasional lewat halaman Pengaturan dan berlaku untuk semua staf.</p>
    </section>
@endsection
