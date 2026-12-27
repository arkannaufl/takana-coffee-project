@extends('layouts.app')

@section('title', 'Transfer Stok | Takana Coffee')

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
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Transfer Stok</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Pemindahan stok antar cabang beserta keputusan dan penerimaannya.</p>
            </div>
            <x-ui.stat-inline :count="$transfers->total()" label="transfer tercatat" icon="item" />
        </div>

        <div data-card="transfer-metrics" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Menunggu</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-amber-700 dark:text-amber-300" data-metric="pending">{{ $metrics['pending'] }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Disetujui / diterima</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-green-700 dark:text-green-300" data-metric="approved">{{ $metrics['approved'] }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Ditolak</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-red-700 dark:text-red-300" data-metric="rejected">{{ $metrics['rejected'] }}</p>
            </x-ui.card>
        </div>

        <x-ui.card :padded="false">
            <div class="border-b border-coffee-200 p-5 dark:border-gray-800">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Daftar transfer</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Filter cabang mencakup cabang asal maupun tujuan.</p>
                    </div>
                    <form method="GET" data-filter="stock-transfers" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end">
                        <label class="flex flex-col gap-1.5">
                            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Cari</span>
                            <input type="search" name="q" value="{{ request('q') }}" placeholder="Kode atau catatan"
                                   class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 xl:w-56">
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Cabang</span>
                            <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 xl:w-44">
                                <option value="">Semua cabang</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Status</span>
                            <select name="status" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 xl:w-40">
                                <option value="">Semua status</option>
                                @foreach (\App\Enums\StockTransferStatus::cases() as $status)
                                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="flex flex-wrap items-center gap-3 xl:justify-end">
                            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                            <a href="{{ route('transfers.index') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                            @can('transfers.create')
                                <x-ui.btn type="button" data-modal-open="transfer-modal" data-url="{{ route('transfers.store') }}" data-title="Buat Transfer Stok">Buat transfer</x-ui.btn>
                            @endcan
                            @can('transfers.report')
                                <x-ui.export-excel :href="route('exports.download', array_filter(['subject' => 'stock_transfers', 'status' => request('status'), 'branch_id' => request('branch_id')]))" variant="secondary" />
                            @endcan
                            </div>
                    </form>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <a href="{{ route('transfers.index', array_filter(['branch_id' => request('branch_id')])) }}" data-tab="all"
                       class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium {{ request('status') ? 'border border-coffee-200 text-gray-600 dark:border-gray-700 dark:text-gray-300' : 'bg-brand-500 text-white dark:bg-brand-300 dark:text-brand-950' }}">
                        Semua
                    </a>
                    @foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'diterima' => 'Diterima'] as $value => $label)
                        <a href="{{ route('transfers.index').'?'.http_build_query(array_filter(['status' => $value, 'branch_id' => request('branch_id')])) }}"
                           data-tab="{{ $value }}"
                           class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium {{ request('status') === $value ? 'bg-brand-500 text-white dark:bg-brand-300 dark:text-brand-950' : 'border border-coffee-200 text-gray-600 dark:border-gray-700 dark:text-gray-300' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($transfers->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="stok" title="Belum ada transfer stok." description="Buat transfer untuk memindahkan stok antar cabang." />
                </div>
            @else
                <x-ui.table :headers="['Kode', 'Dari', 'Ke', 'Baris', 'Status', 'Nilai', 'Aksi']">
                    @foreach ($transfers as $transfer)
                        <tr data-transfer-row="{{ $transfer->id }}">
                            <td class="table-td font-medium whitespace-nowrap text-gray-800 dark:text-white/90">{{ $transfer->code }}</td>
                            <td class="table-td">{{ $transfer->fromBranch?->name ?? '—' }}</td>
                            <td class="table-td">{{ $transfer->toBranch?->name ?? '—' }}</td>
                            <td class="table-td table-num tabular-nums">{{ $transfer->items_count }}</td>
                            <td class="table-td">
                                <x-ui.badge :tone="$statusTone[$transfer->status->value] ?? 'gray'">{{ $transfer->status->label() }}</x-ui.badge>
                            </td>
                            <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $transfer->total_value, 0, ',', '.') }}</td>
                            <td class="table-td">
                                <a href="{{ route('transfers.show', $transfer) }}"
                                   class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-3 text-xs font-medium">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$transfers" />
            @endif
        </x-ui.card>
    </section>

    @can('transfers.create')
        <x-ui.form-modal id="transfer-modal" title="Buat Transfer Stok" max-width="max-w-3xl" submit-label="Kirim transfer"
                         description="Stok berpindah setelah transfer disetujui dan diterima cabang tujuan."
                         :action="route('transfers.store')" :auto-open="$errors->any()">
            @include('transfers._fields')
        </x-ui.form-modal>
    @endcan
@endsection
