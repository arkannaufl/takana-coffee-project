@extends('layouts.app')

@section('title', 'Saldo Cuti | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">Saldo cuti {{ $year }}</p>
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

        @can('leave.balance.update')
            <x-ui.card title="Ubah kuota" description="Perubahan kuota berlaku untuk tahun yang dipilih.">
                <form method="POST" action="{{ route('leaves.balance.update', $target) }}" class="flex flex-col gap-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-ui.form-input id="year" name="year" type="number" label="Tahun" :value="$year" :required="true" />
                        <x-ui.form-input id="quota_days" name="quota_days" type="number" label="Kuota hari" :value="$balance->quota_days" :required="true" />
                    </div>
                    <div>
                        <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                            Simpan kuota
                        </button>
                    </div>
                </form>
            </x-ui.card>
        @endcan

        <div>
            <a href="{{ route('leaves.report') }}" class="-my-2 inline-flex items-center py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Lihat rekap cuti</a>
        </div>
    </section>
@endsection
