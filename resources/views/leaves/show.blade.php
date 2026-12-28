@extends('layouts.app')

@section('title', 'Detail Pengajuan | Takana Coffee')

@php
    $statusTone = ['menunggu' => 'amber', 'disetujui' => 'green', 'ditolak' => 'red', 'dibatalkan' => 'gray'];
    $statusLabel = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'];
    $typeLabel = ['cuti' => 'Cuti', 'izin' => 'Izin', 'sakit' => 'Sakit'];
@endphp

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-start sm:justify-between sm:p-6">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">{{ $typeLabel[$leaveRequest->type->value] ?? ucfirst($leaveRequest->type->value) }}</p>
                <h1 class="mt-1 text-lg font-semibold text-gray-800 dark:text-white/90">{{ $leaveRequest->user->name }}</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    Diajukan {{ $leaveRequest->created_at?->format('d/m/Y H:i') ?? '—' }}
                    @if ($leaveRequest->decider)
                        · diputuskan {{ $leaveRequest->decided_at?->format('d/m/Y H:i') }} oleh {{ $leaveRequest->decider->name }}
                    @endif
                </p>
            </div>
            <x-ui.badge :tone="$statusTone[$leaveRequest->status->value] ?? 'gray'" :data-badge="$leaveRequest->status->value">
                {{ $statusLabel[$leaveRequest->status->value] ?? ucfirst($leaveRequest->status->value) }}
            </x-ui.badge>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-ui.card title="Periode pengajuan">
                <div data-card="leave-period" class="space-y-2">
                    <p class="text-lg font-semibold text-gray-800 dark:text-white/90">
                        {{ $leaveRequest->start_date->format('d/m/Y') }} – {{ $leaveRequest->end_date->format('d/m/Y') }}
                    </p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $leaveRequest->days_count }} hari</p>
                    @if ($leaveRequest->is_beyond_balance)
                        <p class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                            Melebihi kuota cuti
                        </p>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card title="Dampak kuota cuti">
                <div data-card="leave-balance-delta" class="space-y-2">
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Sisa kuota sebelum</span>
                        <span class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ $balanceBefore }} hari terpakai</span>
                    </div>
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Sisa kuota sesudah</span>
                        <span class="text-sm font-semibold text-brand-700 dark:text-brand-300">{{ $balanceAfter }} hari terpakai</span>
                    </div>
                </div>
            </x-ui.card>
        </div>

        <x-ui.card title="Alasan pengajuan">
            <p class="whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $leaveRequest->reason }}</p>

            @if ($leaveRequest->attachment)
                <a href="{{ $leaveRequest->attachment->url() }}" target="_blank" rel="noopener"
                   class="mt-4 inline-flex items-center gap-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 16.5V6.75m0 0L8.25 10.5M12 6.75l3.75 3.75M4.5 16.5v1.5a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    Lihat surat dokter
                </a>
            @endif

            @if ($leaveRequest->decision_note)
                <div class="mt-4 rounded-xl border border-coffee-200 bg-coffee-50 p-4 dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Catatan keputusan</p>
                    <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">{{ $leaveRequest->decision_note }}</p>
                </div>
            @endif
        </x-ui.card>

        @can('leave.decide', $leaveRequest)
            @if ($leaveRequest->status->value === 'menunggu')
                <x-ui.card title="Keputusan" description="Persetujuan akan menyinkronkan presensi pada periode ini.">
                    <form method="POST" action="{{ route('leaves.decide', $leaveRequest) }}" data-decision-panel class="flex flex-col gap-4">
                        @csrf
                        <x-ui.select id="decision" name="decision" label="Keputusan" :required="true"
                                     :options="['disetujui' => 'Setujui', 'ditolak' => 'Tolak']" :selected="old('decision')" />
                        <x-ui.form-input id="decision_note" name="decision_note" label="Catatan keputusan" :value="old('decision_note')" />
                        <div>
                            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                                Simpan keputusan
                            </button>
                        </div>
                    </form>
                </x-ui.card>
            @endif
        @endcan

        <div>
            <a href="{{ url()->previous() }}" class="-my-2 inline-flex items-center py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Kembali</a>
        </div>
    </section>
@endsection
