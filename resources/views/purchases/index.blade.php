@extends('layouts.app')

@section('title', 'Pengajuan Pembelian | Takana Coffee')

@php
    $detailRoute = fn ($purchase) => $forStaff
        ? route('staff.purchase-requests.show', $purchase)
        : route('purchases.show', $purchase);

    $statusTone = [
        'menunggu' => 'amber',
        'disetujui_sebagian' => 'brand',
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
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Pengajuan Pembelian</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
                    @if ($forStaff)
                        Daftar pengajuan yang Anda kirim untuk cabang Anda.
                    @else
                        Seluruh pengajuan pembelian cabang dengan status keputusan terbaru.
                    @endif
                </p>
            </div>
            <x-ui.stat-inline :count="$purchases->total()" label="pengajuan tercatat" icon="document" />
        </div>

        <div data-card="purchase-metrics" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Menunggu</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90" data-metric="pending">{{ $metrics['pending'] }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Nilai menunggu</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90" data-metric="pending-amount">Rp {{ number_format($metrics['pending_amount'], 0, ',', '.') }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Disetujui</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-green-700 dark:text-green-300" data-metric="approved">{{ $metrics['approved'] }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Disetujui sebagian</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-brand-700 dark:text-brand-300" data-metric="partially-approved">{{ $metrics['partially_approved'] }}</p>
            </x-ui.card>
            <div class="sm:col-span-2 lg:col-span-1">
                <x-ui.card>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Ditolak</p>
                    <p class="mt-3 text-title-sm font-semibold tabular-nums text-red-700 dark:text-red-300" data-metric="rejected">{{ $metrics['rejected'] }}</p>
                </x-ui.card>
            </div>
        </div>

        <x-ui.card :padded="false">
            <div class="border-b border-coffee-200 p-5 dark:border-gray-800">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Daftar pengajuan</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Terbaru di atas. Gunakan tab status untuk mempersempit.</p>
                    </div>
                    <form method="GET" data-filter="purchase-requests" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end">
                        <label class="flex flex-col gap-1.5">
                            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Cari</span>
                            <input type="search" name="q" value="{{ request('q') }}" placeholder="Kode atau catatan"
                                   class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 xl:w-56">
                        </label>
                        @unless ($forStaff)
                            <label class="flex flex-col gap-1.5">
                                <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Cabang</span>
                                <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 xl:w-44">
                                    <option value="">Semua cabang</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endunless
                        <label class="flex flex-col gap-1.5">
                            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Status</span>
                            <select name="status" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 xl:w-40">
                                <option value="">Semua status</option>
                                @foreach (\App\Enums\PurchaseStatus::cases() as $status)
                                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="flex flex-wrap items-center gap-3 xl:justify-end">
                            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                            <a href="{{ $forStaff ? route('staff.purchase-requests.index') : route('purchases.index') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-amber-100 px-3 py-1.5 text-xs font-medium text-amber-700 ring-1 ring-amber-600/10 dark:bg-amber-500/10 dark:text-amber-300">
                            <span class="size-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                            {{ $metrics['pending'] }} menunggu tinjauan
                            </span>
                            @can('purchase.create')
                                <x-ui.btn type="button" data-modal-open="beli-modal" data-url="{{ route('staff.purchase-requests.store') }}" data-title="Buat Pengajuan Pembelian">Buat pengajuan</x-ui.btn>
                            @endcan
                            @can('purchase.report')
                                <x-ui.export-excel :href="route('exports.download', array_filter(['subject' => 'purchase_requests', 'status' => request('status'), 'branch_id' => request('branch_id')]))" variant="secondary" />
                            @endcan
                            </div>
                    </form>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <a href="{{ $forStaff ? route('staff.purchase-requests.index') : route('purchases.index') }}" data-tab="all"
                       class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium {{ request('status') ? 'border border-coffee-200 text-gray-600 dark:border-gray-700 dark:text-gray-300' : 'bg-brand-500 text-white dark:bg-brand-300 dark:text-brand-950' }}">
                        Semua
                    </a>
                    @foreach (['menunggu' => 'Menunggu', 'disetujui_sebagian' => 'Sebagian', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'diterima' => 'Diterima'] as $value => $label)
                        <a href="{{ ($forStaff ? route('staff.purchase-requests.index') : route('purchases.index')).'?'.http_build_query(array_filter(['status' => $value, 'branch_id' => request('branch_id')])) }}"
                           data-tab="{{ $value }}"
                           class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium {{ request('status') === $value ? 'bg-brand-500 text-white dark:bg-brand-300 dark:text-brand-950' : 'border border-coffee-200 text-gray-600 dark:border-gray-700 dark:text-gray-300' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($purchases->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="berkas" title="Belum ada pengajuan pembelian." description="Ajukan kebutuhan barang cabang untuk memulai." />
                </div>
            @else
                <x-ui.table :headers="['Kode', 'Diajukan', 'Cabang', 'Pemohon', 'Total diajukan', 'Status', 'Aksi']">
                    @foreach ($purchases as $purchase)
                        <tr data-purchase-row="{{ $purchase->id }}">
                            <td class="table-td font-medium whitespace-nowrap text-gray-800 dark:text-white/90">{{ $purchase->code }}</td>
                            <td class="table-td whitespace-nowrap">{{ $purchase->submitted_at?->format('d/m/Y') ?? '—' }}</td>
                            <td class="table-td">{{ $purchase->branch?->name ?? '—' }}</td>
                            <td class="table-td">{{ $purchase->requester?->name ?? '—' }}</td>
                            <td class="table-td table-num whitespace-nowrap tabular-nums">Rp {{ number_format((float) $purchase->total_requested, 0, ',', '.') }}</td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$statusTone[$purchase->status->value] ?? 'gray'">{{ $purchase->status->label() }}</x-ui.badge>
                            </td>
                            <td class="table-td">
                                <a href="{{ $detailRoute($purchase) }}"
                                   class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-3 text-xs font-medium">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$purchases" />
            @endif
        </x-ui.card>
    </section>

    @can('purchase.create')
        <x-ui.form-modal id="beli-modal" title="Buat Pengajuan Pembelian" max-width="max-w-3xl" submit-label="Kirim pengajuan"
                         description="Pengajuan dikirim ke manager purchasing untuk diputuskan per baris barang."
                         :action="route('staff.purchase-requests.store')" :auto-open="$errors->any()">
            <div x-data="{ rows: [{ item_id: '', qty_requested: '' }] }" x-on:modal-open.window="rows = [{ item_id: '', qty_requested: '' }]" class="flex flex-col gap-5">
                @include('purchases._fields')
            </div>
        </x-ui.form-modal>
    @endcan
@endsection
