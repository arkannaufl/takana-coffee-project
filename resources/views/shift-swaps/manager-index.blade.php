@extends('layouts.app')

@section('title', 'Persetujuan Tukar Shift | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Persetujuan Tukar Shift</h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Penolakan wajib menyertakan alasan; persetujuan langsung menukar kedua jadwal.</p>
        </div>

        <x-ui.card :padded="false">
            @if ($requests->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="kalender" title="Tidak ada pengajuan." description="Pengajuan tukar shift dari staf cabang akan muncul di sini." />
                </div>
            @else
                <x-ui.table :headers="['Pemohon', 'Target', 'Aksi']">
                    @foreach ($requests as $request)
                        <tr data-swap-row="{{ $request->id }}">
                            <td class="table-td">{{ $request->requesterSchedule->user->name }}</td>
                            <td class="table-td">{{ $request->targetSchedule->user->name }}</td>
                            <td class="table-td">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
                                    <form method="POST" action="{{ route('shift-swaps.approve', $request) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-lg bg-brand-500 px-3 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                                            Setujui
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('shift-swaps.reject', $request) }}" class="flex items-center gap-2">
                                        @csrf
                                        <input name="note" required placeholder="Alasan" aria-label="Alasan penolakan"
                                               class="h-9 w-36 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-lg border border-red-200 px-3 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-500/30 dark:text-red-300 dark:hover:bg-red-500/10">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$requests" />
            @endif
        </x-ui.card>
    </section>
@endsection
