@extends('layouts.app')

@section('title', 'Detail Pengajuan Pembelian | Takana Coffee')

@php
    $indexRoute = auth()->user()->role === 'staf' ? route('staff.purchase-requests.index') : route('purchases.index');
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
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-start sm:justify-between sm:p-6">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">Pengajuan pembelian</p>
                <h1 class="mt-1 text-lg font-semibold text-gray-800 dark:text-white/90">{{ $purchase->code }}</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ $purchase->branch?->name ?? 'Tanpa cabang' }} · diajukan {{ $purchase->requester?->name ?? '—' }}
                    @if ($purchase->submitted_at)
                        pada {{ $purchase->submitted_at->format('d/m/Y H:i') }}
                    @endif
                    @if ($purchase->needed_at)
                        · dibutuhkan {{ $purchase->needed_at->format('d/m/Y') }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge :tone="$statusTone[$purchase->status->value] ?? 'gray'">{{ $purchase->status->label() }}</x-ui.badge>
                <a href="{{ $indexRoute }}"
                   class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-4 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">
                    Kembali
                </a>
            </div>
        </div>

        <div data-card="purchase-summary" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Total diajukan</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format((float) $purchase->total_requested, 0, ',', '.') }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Total disetujui</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-green-700 dark:text-green-300">Rp {{ number_format((float) $purchase->total_approved, 0, ',', '.') }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Baris barang</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">{{ $purchase->items->count() }}</p>
            </x-ui.card>
        </div>

        @if ($purchase->note)
            <x-ui.card title="Catatan pemohon">
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $purchase->note }}</p>
            </x-ui.card>
        @endif

        <x-ui.card :padded="false" title="Rincian barang">
            <div data-table="purchase-items">
                <x-ui.table :headers="['Barang', 'Qty diajukan', 'Qty disetujui', 'Harga satuan', 'Subtotal']">
                    @foreach ($items as $row)
                        <tr>
                            <td class="table-td">
                                <p class="font-medium text-gray-800 dark:text-white/90">{{ $row->item?->name ?? '—' }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">{{ $row->item?->unit->label() }}</p>
                            </td>
                            <td class="table-td table-num tabular-nums">{{ number_format((float) $row->qty_requested, 3, ',', '.') }}</td>
                            <td class="table-td table-num tabular-nums">{{ number_format((float) $row->qty_approved, 3, ',', '.') }}</td>
                            <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row->unit_price, 0, ',', '.') }}</td>
                            <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$items" />
            </div>

            <div class="divide-y divide-coffee-200 border-t border-coffee-200 dark:divide-gray-800 dark:border-gray-800">
                <div class="flex items-center justify-between px-5 py-3 sm:px-6">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total diajukan</p>
                    <p class="text-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format((float) $purchase->total_requested, 0, ',', '.') }}</p>
                </div>
                <div class="flex items-center justify-between px-5 py-3 sm:px-6">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total disetujui</p>
                    <p class="text-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format((float) $purchase->total_approved, 0, ',', '.') }}</p>
                </div>
            </div>
        </x-ui.card>

        @if (in_array($purchase->status->value, ['disetujui', 'disetujui_sebagian'], true))
            @can('receive', $purchase)
                <div class="flex justify-end">
                    <x-ui.btn type="button" data-modal-open="terima-modal" data-url="{{ route('purchases.receive', $purchase) }}" data-title="Terima Barang">Terima barang</x-ui.btn>
                </div>
            @endcan
        @endif

        @if ($drafts->isNotEmpty())
            <x-ui.card title="Draft Kas Terkait">
                <p class="text-sm text-gray-600 dark:text-gray-400">Draft dari penerimaan barang ini menunggu konfirmasi manager keuangan.</p>
                <ul class="mt-4 divide-y divide-coffee-200 dark:divide-gray-800">
                    @foreach ($drafts as $draft)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                            <span class="font-medium text-gray-800 dark:text-white/90">{{ $draft->account?->name ?? '—' }}</span>
                            <span class="tabular-nums text-gray-700 dark:text-gray-300">Rp {{ number_format((float) $draft->amount, 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif

        @can('cash.viewAny')
            @if ($purchase->cashTransaction)
                <x-ui.card title="Draft kas">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Draft belum dihitung sebagai kas final; konfirmasi dilakukan manager keuangan.</p>
                        <div class="flex flex-wrap items-center gap-2">
                            @can('cash.confirm')
                                <x-ui.btn :href="route('cash.drafts.index')" variant="secondary">Konfirmasi draft</x-ui.btn>
                            @endcan
                            <x-ui.export-excel :href="route('exports.download', ['subject' => 'cash_transactions', 'status' => 'draft'])" variant="secondary" />
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <dt class="text-xs text-gray-600 dark:text-gray-400">Akun</dt>
                            <dd class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ $purchase->cashTransaction->account?->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-600 dark:text-gray-400">Kategori</dt>
                            <dd class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ $purchase->cashTransaction->expenseCategory?->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-600 dark:text-gray-400">Status</dt>
                            <dd class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ $purchase->cashTransaction->status->label() }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-600 dark:text-gray-400">Jumlah</dt>
                            <dd class="mt-1 text-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format((float) $purchase->cashTransaction->amount, 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                </x-ui.card>
            @endif
        @endcan

        @if ($purchase->decisions->isNotEmpty())
            <x-ui.card title="Riwayat keputusan" :padded="false">
                <ul class="divide-y divide-coffee-200 dark:divide-gray-800">
                    @foreach ($purchase->decisions as $decision)
                        <li class="px-5 py-4 sm:px-6">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ $decision->action->label() }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    {{ $decision->actor?->name ?? '—' }} · {{ $decision->created_at?->format('d/m/Y H:i') }}
                                </p>
                                <p class="ms-auto text-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format((float) $decision->amount_approved, 0, ',', '.') }}</p>
                            </div>
                            @if ($decision->reason)
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $decision->reason }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif

        @if ($purchase->status === \App\Enums\PurchaseStatus::Menunggu && auth()->user()->can('decide', $purchase))
            <div data-decision-panel class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
                <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Putuskan Pengajuan</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Catatan wajib bila tidak disetujui penuh.</p>

                @if ($errors->any())
                    <div class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('purchases.decide', $purchase) }}" class="mt-4 flex flex-col gap-4"
                      x-data="{ action: '{{ old('action', 'setuju') }}' }">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <label class="flex flex-col gap-1.5">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Keputusan</span>
                            <select id="action" name="action" x-model="action"
                                    class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300" required>
                                @foreach (\App\Enums\PurchaseDecisionAction::cases() as $action)
                                    <option value="{{ $action->value }}">{{ $action->label() }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="flex flex-col gap-1.5 sm:col-span-2">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Catatan</span>
                            <input id="reason" name="reason" type="text" value="{{ old('reason') }}"
                                   x-bind:required="action !== 'setuju'" placeholder="Wajib bila tidak disetujui penuh"
                                   class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        </label>
                    </div>

                    <div class="space-y-3">
                        @foreach ($purchase->items as $index => $row)
                            <div class="grid grid-cols-1 items-end gap-3 rounded-xl border border-coffee-200 p-3 dark:border-gray-700 sm:grid-cols-4">
                                <p class="text-sm text-gray-700 dark:text-gray-300 sm:col-span-3">
                                    {{ $row->item?->name ?? '—' }} · diajukan {{ number_format((float) $row->qty_requested, 3, ',', '.') }}
                                </p>
                                <div>
                                    <label class="mb-1.5 block text-xs text-gray-600 dark:text-gray-400" for="qty-{{ $row->id }}">Disetujui</label>
                                    <input type="hidden" name="items[{{ $index }}][id]" value="{{ $row->id }}">
                                    <input id="qty-{{ $row->id }}" name="items[{{ $index }}][qty_approved]" type="number" step="0.001" min="0"
                                           max="{{ (float) $row->qty_requested }}" value="{{ old("items.{$index}.qty_approved", (float) $row->qty_approved) }}"
                                           class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm tabular-nums text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300" required>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                            Simpan keputusan
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </section>

    @if (in_array($purchase->status->value, ['disetujui', 'disetujui_sebagian'], true) && Gate::allows('receive', $purchase))
        <x-ui.form-modal id="terima-modal" title="Terima Barang" max-width="max-w-4xl" submit-label="Simpan penerimaan"
                         description="Qty diterima boleh kurang dari yang disetujui. Bukti foto atau nota wajib dilampirkan."
                         :action="route('purchases.receive', $purchase)" :auto-open="$errors->any()">
            @include('purchases._receive-fields')
        </x-ui.form-modal>
    @endif
@endsection
