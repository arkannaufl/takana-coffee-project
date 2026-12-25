@extends('layouts.app')

@section('title', 'Detail Transfer Stok | Takana Coffee')

@php
    $statusTone = [
        'menunggu' => 'amber',
        'disetujui' => 'green',
        'ditolak' => 'red',
        'diterima' => 'green',
        'dibatalkan' => 'gray',
    ];
@endphp

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-start sm:justify-between sm:p-6">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">Transfer stok</p>
                <h1 class="mt-1 text-lg font-semibold text-gray-800 dark:text-white/90">{{ $transfer->code }}</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ $transfer->fromBranch?->name ?? '—' }} ke {{ $transfer->toBranch?->name ?? '—' }} · diajukan {{ $transfer->requester?->name ?? '—' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge :tone="$statusTone[$transfer->status->value] ?? 'gray'">{{ $transfer->status->label() }}</x-ui.badge>
                <x-ui.btn :href="route('transfers.index')" variant="secondary">Kembali</x-ui.btn>
            </div>
        </div>

        <div data-card="transfer-summary" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Dari cabang</p>
                <p class="mt-3 text-sm font-semibold text-gray-800 dark:text-white/90">{{ $transfer->fromBranch?->name ?? '—' }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Ke cabang</p>
                <p class="mt-3 text-sm font-semibold text-gray-800 dark:text-white/90">{{ $transfer->toBranch?->name ?? '—' }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Total nilai</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format((float) $transfer->total_value, 0, ',', '.') }}</p>
            </x-ui.card>
        </div>

        @if ($transfer->note)
            <x-ui.card title="Catatan">
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $transfer->note }}</p>
            </x-ui.card>
        @endif

        @if ($transfer->reason)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                Alasan keputusan: {{ $transfer->reason }}
            </div>
        @endif

        <x-ui.card :padded="false" title="Rincian barang">
            <div data-table="transfer-items">
                <x-ui.table :headers="['Barang', 'Qty', 'Harga satuan', 'Subtotal']">
                    @foreach ($items as $row)
                        <tr>
                            <td class="table-td">
                                <p class="font-medium text-gray-800 dark:text-white/90">{{ $row->item?->name ?? '—' }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">{{ $row->item?->unit->label() }}</p>
                            </td>
                            <td class="table-td table-num tabular-nums">{{ number_format((float) $row->qty, 3, ',', '.') }}</td>
                            <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row->unit_cost, 0, ',', '.') }}</td>
                            <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$items" />
            </div>

            <div class="flex items-center justify-between border-t border-coffee-200 px-5 py-4 dark:border-gray-800 sm:px-6">
                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total nilai</p>
                <p class="text-lg font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format((float) $transfer->total_value, 0, ',', '.') }}</p>
            </div>
        </x-ui.card>

        @if ($transfer->status === \App\Enums\StockTransferStatus::Menunggu && auth()->user()->can('decide', $transfer))
            <div data-decision-panel class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
                <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Putuskan Transfer</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Alasan wajib diisi bila menolak.</p>

                @if ($errors->any())
                    <div class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('transfers.decide', $transfer) }}" class="mt-4 flex flex-col gap-4"
                      x-data="{ decision: 'setuju' }">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <label class="flex flex-col gap-1.5">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Keputusan</span>
                            <select id="decision" name="decision" x-model="decision"
                                    class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300" required>
                                <option value="setuju">Setuju</option>
                                <option value="tolak">Tolak</option>
                            </select>
                        </label>
                        <label class="flex flex-col gap-1.5 sm:col-span-2">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Alasan</span>
                            <input id="reason" name="reason" type="text" value="{{ old('reason') }}"
                                   x-bind:required="decision === 'tolak'" placeholder="Wajib bila menolak"
                                   class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        </label>
                    </div>
                    <div>
                        <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                            Simpan keputusan
                        </button>
                    </div>
                </form>
            </div>
        @endif

        @if ($transfer->status === \App\Enums\StockTransferStatus::Disetujui && auth()->user()->can('receive', $transfer))
            <form method="POST" action="{{ route('transfers.receive', $transfer) }}" class="flex justify-end">
                @csrf
                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                    Terima transfer
                </button>
            </form>
        @endif
    </section>
@endsection
