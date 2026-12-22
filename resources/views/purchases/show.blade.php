@extends('layouts.app')

@section('title', 'Detail Pengajuan Pembelian | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Pengajuan Pembelian', 'url' => auth()->user()->role === 'staf' ? route('staff.purchase-requests.index') : route('purchases.index')],
        ['label' => $purchase->code],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $purchase->code }}</h3>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $purchase->status->label() }} · {{ $purchase->branch?->name ?? '-' }} · diajukan {{ $purchase->requester?->name ?? '-' }}
                    @if ($purchase->needed_at)
                        · dibutuhkan {{ $purchase->needed_at->format('Y-m-d') }}
                    @endif
                </p>
            </div>
            <a href="{{ auth()->user()->role === 'staf' ? route('staff.purchase-requests.index') : route('purchases.index') }}" class="rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80">Kembali</a>
        </div>

        @if ($purchase->note)
            <p class="mt-3 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-200">{{ $purchase->note }}</p>
        @endif

        <div class="mt-4 overflow-x-auto">
            <table class="w-full table-auto border-collapse">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Barang</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Qty Diajukan</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Qty Disetujui</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Harga Satuan</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchase->items as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="px-4 py-2">{{ $row->item?->name ?? '-' }}</td>
                            <td class="px-4 py-2">{{ number_format((float) $row->qty_requested, 3, ',', '.') }}</td>
                            <td class="px-4 py-2">{{ number_format((float) $row->qty_approved, 3, ',', '.') }}</td>
                            <td class="px-4 py-2">Rp {{ number_format((float) $row->unit_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-2">Rp {{ number_format((float) $row->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Total diajukan</td>
                        <td class="px-4 py-2 font-semibold text-gray-800 dark:text-white/90">Rp {{ number_format((float) $purchase->total_requested, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="4" class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Total disetujui</td>
                        <td class="px-4 py-2 font-semibold text-gray-800 dark:text-white/90">Rp {{ number_format((float) $purchase->total_approved, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($purchase->status->value === 'disetujui' || $purchase->status->value === 'disetujui_sebagian')
            @can('receive', $purchase)
                <a href="{{ route('purchases.receive.create', $purchase) }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">Terima Barang</a>
            @endcan
        @endif

        @can('cash.viewAny')
            @if ($purchase->cashTransaction)
            <div class="mt-6 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90">Draft Kas</h4>
                    <div class="flex items-center gap-2">
                        @can('cash.confirm')
                            <a href="{{ route('cash.drafts.index') }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">Konfirmasi Draft</a>
                        @endcan
                        <a href="{{ route('exports.download', ['subject' => 'cash_transactions', 'status' => 'draft']) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Export XLSX</a>
                    </div>
                </div>

                <dl class="mt-3 grid grid-cols-1 gap-2 text-sm text-gray-700 sm:grid-cols-2 dark:text-gray-200">
                    <div>
                        <dt class="text-gray-500">Akun</dt>
                        <dd>{{ $purchase->cashTransaction->account?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Kategori</dt>
                        <dd>{{ $purchase->cashTransaction->expenseCategory?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Status</dt>
                        <dd>{{ $purchase->cashTransaction->status->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Jumlah</dt>
                        <dd>Rp {{ number_format((float) $purchase->cashTransaction->amount, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <p class="mt-2 text-xs text-gray-500">Draft belum dihitung sebagai kas final; konfirmasi dilakukan manager keuangan di halaman Draft Kas.</p>
            </div>
            @endif
        @endcan

        @if ($purchase->decisions->isNotEmpty())
            <div class="mt-6">
                <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90">Riwayat Keputusan</h4>
                <ul class="mt-2 space-y-2">
                    @foreach ($purchase->decisions as $decision)
                        <li class="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-200">
                            <span class="font-medium">{{ $decision->action->label() }}</span>
                            · {{ $decision->actor?->name ?? '-' }}
                            · {{ $decision->created_at?->format('Y-m-d H:i') }}
                            · Rp {{ number_format((float) $decision->amount_approved, 0, ',', '.') }}
                            @if ($decision->reason)
                                <span class="block text-gray-500">{{ $decision->reason }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($purchase->status === \App\Enums\PurchaseStatus::Menunggu && auth()->user()->can('decide', $purchase))
            <div class="mt-6 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90">Putuskan Pengajuan</h4>

                @if ($errors->any())
                    <div class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('purchases.decide', $purchase) }}" class="mt-3 space-y-3" x-data="{ action: '{{ old('action', 'setuju') }}' }">
                    @csrf

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="action">Keputusan</label>
                            <select id="action" name="action" x-model="action" class="w-full rounded-lg border px-3 py-2" required>
                                @foreach (\App\Enums\PurchaseDecisionAction::cases() as $action)
                                    <option value="{{ $action->value }}">{{ $action->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="reason">Catatan</label>
                            <input id="reason" name="reason" type="text" value="{{ old('reason') }}" class="w-full rounded-lg border px-3 py-2" x-bind:required="action !== 'setuju'" placeholder="Wajib bila tidak disetujui penuh">
                        </div>
                    </div>

                    <div class="space-y-2">
                        @foreach ($purchase->items as $index => $row)
                            <div class="grid grid-cols-1 items-end gap-2 sm:grid-cols-4">
                                <p class="text-sm text-gray-700 sm:col-span-3 dark:text-gray-200">
                                    {{ $row->item?->name ?? '-' }} · diajukan {{ number_format((float) $row->qty_requested, 3, ',', '.') }}
                                </p>
                                <div>
                                    <label class="mb-1 block text-xs text-gray-500" for="qty-{{ $row->id }}">Disetujui</label>
                                    <input type="hidden" name="items[{{ $index }}][id]" value="{{ $row->id }}">
                                    <input id="qty-{{ $row->id }}" name="items[{{ $index }}][qty_approved]" type="number" step="0.001" min="0"
                                        max="{{ (float) $row->qty_requested }}" value="{{ old("items.{$index}.qty_approved", (float) $row->qty_approved) }}"
                                        class="w-full rounded-lg border px-3 py-2" required>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button class="rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Simpan Keputusan</button>
                </form>
            </div>
        @endif
    </div>
@endsection
