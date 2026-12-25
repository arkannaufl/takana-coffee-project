@extends('layouts.app')

@section('title', 'Tukar Shift | Takana Coffee')

@php
    $statusTone = ['menunggu' => 'amber', 'disetujui' => 'green', 'ditolak' => 'red', 'dibatalkan' => 'gray'];
    $statusLabel = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'];
@endphp

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Tukar Shift</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Pengajuan hanya bisa dibatalkan selama masih menunggu keputusan.</p>
            </div>
            <x-ui.btn :href="route('shift-swaps.create')">Ajukan Tukar Shift</x-ui.btn>
        </div>

        <x-ui.card :padded="false">
            @if ($requests->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Belum ada pengajuan." description="Ajukan tukar shift bila jadwal bertabrakan dengan keperluan lain." />
                </div>
            @else
                <x-ui.table :headers="['Pemohon', 'Target', 'Status', 'Aksi']">
                    @foreach ($requests as $request)
                        <tr data-swap-row="{{ $request->id }}">
                            <td class="table-td">{{ $request->requesterSchedule->user->name }}</td>
                            <td class="table-td">{{ $request->targetSchedule->user->name }}</td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$statusTone[$request->status] ?? 'gray'">{{ $statusLabel[$request->status] ?? ucfirst($request->status) }}</x-ui.badge>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                @if ($request->status === 'menunggu')
                                    <form method="POST" action="{{ route('shift-swaps.destroy', $request) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-red-700 hover:underline dark:text-red-300">Batalkan</button>
                                    </form>
                                @else
                                    <span class="text-sm text-gray-600 dark:text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$requests" />
            @endif
        </x-ui.card>
    </section>
@endsection
