@extends('layouts.app')

@section('title', 'Cuti & Izin | Takana Coffee')

@php
    $statusTone = ['menunggu' => 'amber', 'disetujui' => 'green', 'ditolak' => 'red', 'dibatalkan' => 'gray'];
    $statusLabel = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'];
    $typeLabel = ['cuti' => 'Cuti', 'izin' => 'Izin', 'sakit' => 'Sakit'];
@endphp

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Cuti & Izin</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Ajukan cuti, izin, atau sakit dan pantau status persetujuannya.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.stat-inline :count="$leaveRequests->total()" label="pengajuan cuti" icon="calendar" />
                @can('leave.create')
                    <x-ui.btn type="button" data-modal-open="cuti-modal" data-url="{{ route('leaves.store') }}" data-title="Ajukan Cuti & Izin">Ajukan cuti</x-ui.btn>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui.card>
                <div data-card="leave-balance">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Kuota tahun berjalan</p>
                    <p class="mt-3 text-title-sm font-semibold text-brand-700 dark:text-brand-300">{{ $balance->remainingDays() }} hari</p>
                    <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">dari kuota {{ $balance->quota_days }} hari</p>
                </div>
            </x-ui.card>

            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Menunggu persetujuan</p>
                <p class="mt-3 text-title-sm font-semibold text-amber-700 dark:text-amber-300">{{ $leaveRequests->where('status.value', 'menunggu')->count() }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Pengajuan yang belum diputuskan</p>
            </x-ui.card>

            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Terpakai tahun ini</p>
                <p class="mt-3 text-title-sm font-semibold text-gray-800 dark:text-white/90">{{ $balance->used_days }} hari</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Termasuk pengajuan yang telah disetujui</p>
            </x-ui.card>
        </div>

        <x-ui.card :padded="false">
            @if ($leaveRequests->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="kalender" title="Belum ada pengajuan" description="Pengajuan cuti, izin, atau sakit akan muncul di sini." />
                </div>
            @else
                <div data-leave-table>
                    <x-ui.table :headers="['Jenis', 'Periode', 'Hari', 'Status', 'Aksi']">
                        @foreach ($leaveRequests as $leave)
                            <tr>
                                <td class="table-td">
                                    <p class="font-medium text-gray-800 dark:text-white/90">{{ $typeLabel[$leave->type->value] ?? ucfirst($leave->type->value) }}</p>
                                    <p class="text-xs text-gray-600 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($leave->reason, 48) }}</p>
                                </td>
                                <td class="table-td whitespace-nowrap">{{ $leave->start_date->format('d/m/Y') }} – {{ $leave->end_date->format('d/m/Y') }}</td>
                                <td class="table-td table-num">{{ $leave->days_count }}</td>
                                <td class="table-td">
                                    <x-ui.badge :tone="$statusTone[$leave->status->value] ?? 'gray'" :data-badge="$leave->status->value">
                                        {{ $statusLabel[$leave->status->value] ?? ucfirst($leave->status->value) }}
                                    </x-ui.badge>
                                </td>
                                <td class="table-td">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <a href="{{ route('leaves.show', $leave) }}" class="-my-2 inline-flex items-center py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Detail</a>
                                        @if ($leave->attachment)
                                            <a href="{{ $leave->attachment->url() }}" class="-my-2 inline-flex items-center py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Surat dokter</a>
                                        @endif
                                        @if ($leave->status->value === 'menunggu')
                                            <form method="POST" action="{{ route('leaves.cancel', $leave) }}" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-medium text-red-600 hover:underline dark:text-red-400">Batalkan</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                </div>

                <x-ui.pagination :paginator="$leaveRequests" />
            @endif
        </x-ui.card>
    </section>

    @can('leave.create')
        <x-ui.form-modal id="cuti-modal" title="Ajukan Cuti & Izin" max-width="max-w-2xl" submit-label="Kirim pengajuan"
                         description="Pengajuan akan masuk antrean persetujuan manager operasional."
                         :action="route('leaves.store')" :auto-open="$errors->any()">
            @include('leaves._fields')
        </x-ui.form-modal>
    @endcan
@endsection
