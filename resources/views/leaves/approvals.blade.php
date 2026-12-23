@extends('layouts.app')

@section('title', 'Persetujuan Cuti | Takana Coffee')

@php
    $typeLabel = ['cuti' => 'Cuti', 'izin' => 'Izin', 'sakit' => 'Sakit'];
@endphp

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Persetujuan Cuti & Izin</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">Pengajuan berstatus menunggu. Buka detail untuk menyetujui atau menolak.</p>
            </div>
            <div class="inline-flex w-fit items-center gap-2 rounded-full bg-coffee-200 px-3 py-1.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                <span class="size-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                {{ $leaveRequests->total() }} pengajuan menunggu
            </div>
        </div>

        <x-ui.card :padded="false">
            <form method="GET" action="{{ route('leaves.approvals') }}" data-filter="leave-queue"
                  class="grid grid-cols-1 gap-4 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 lg:grid-cols-3 lg:items-end">
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Jenis</span>
                    <select name="type" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua jenis</option>
                        @foreach ($typeLabel as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Cabang</span>
                    <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="flex items-center gap-4">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                        Saring
                    </button>
                    <a href="{{ route('leaves.approvals') }}" class="whitespace-nowrap text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                </div>
            </form>

            @if ($leaveRequests->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Tidak ada pengajuan menunggu" description="Antrean bersih untuk filter yang dipilih." />
                </div>
            @else
                <x-ui.table :headers="['Pemohon', 'Jenis', 'Periode', 'Hari', 'Alasan', 'Aksi']">
                    @foreach ($leaveRequests as $leaveRequest)
                        <tr>
                            <td class="table-td">
                                <p class="font-medium text-gray-800 dark:text-white/90">{{ $leaveRequest->user->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $leaveRequest->user->branch?->name ?? 'Tanpa cabang' }}</p>
                            </td>
                            <td class="table-td">{{ $typeLabel[$leaveRequest->type->value] ?? ucfirst($leaveRequest->type->value) }}</td>
                            <td class="table-td whitespace-nowrap">{{ $leaveRequest->start_date->format('d/m/Y') }} – {{ $leaveRequest->end_date->format('d/m/Y') }}</td>
                            <td class="table-td table-num">{{ $leaveRequest->days_count }}</td>
                            <td class="table-td">{{ \Illuminate\Support\Str::limit($leaveRequest->reason, 60) }}</td>
                            <td class="table-td">
                                <a href="{{ route('leaves.show', $leaveRequest) }}"
                                   class="inline-flex h-9 items-center rounded-lg bg-brand-500 px-3 text-xs font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                                    Setujui
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="border-t border-coffee-200 p-5 dark:border-gray-800">
                    <x-ui.pagination :paginator="$leaveRequests" />
                </div>
            @endif
        </x-ui.card>
    </section>
@endsection
