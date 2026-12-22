@extends('layouts.app')

@section('title', 'Detail Transfer Stok | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Transfer Stok', 'url' => route('transfers.index')],
        ['label' => $transfer->code],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $transfer->code }}</h3>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $transfer->status->label() }} · {{ $transfer->fromBranch?->name ?? '-' }} → {{ $transfer->toBranch?->name ?? '-' }}
                    · diajukan {{ $transfer->requester?->name ?? '-' }}
                </p>
            </div>
            <a href="{{ route('transfers.index') }}" class="rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80">Kembali</a>
        </div>

        @if ($transfer->note)
            <p class="mt-3 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-200">{{ $transfer->note }}</p>
        @endif

        @if ($transfer->reason)
            <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">Alasan: {{ $transfer->reason }}</p>
        @endif

        <div class="mt-4 overflow-x-auto">
            <table class="w-full table-auto border-collapse">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Barang</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Qty</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Harga Satuan</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transfer->items as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="px-4 py-2">{{ $row->item?->name ?? '-' }}</td>
                            <td class="px-4 py-2">{{ number_format((float) $row->qty, 3, ',', '.') }}</td>
                            <td class="px-4 py-2">Rp {{ number_format((float) $row->unit_cost, 0, ',', '.') }}</td>
                            <td class="px-4 py-2">Rp {{ number_format((float) $row->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Total nilai</td>
                        <td class="px-4 py-2 font-semibold text-gray-800 dark:text-white/90">Rp {{ number_format((float) $transfer->total_value, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($transfer->status === \App\Enums\StockTransferStatus::Menunggu && auth()->user()->can('decide', $transfer))
            <div class="mt-6 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90">Putuskan Transfer</h4>

                @if ($errors->any())
                    <div class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('transfers.decide', $transfer) }}" class="mt-3 space-y-3" x-data="{ decision: 'setuju' }">
                    @csrf

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="decision">Keputusan</label>
                            <select id="decision" name="decision" x-model="decision" class="w-full rounded-lg border px-3 py-2" required>
                                <option value="setuju">Setuju</option>
                                <option value="tolak">Tolak</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="reason">Alasan</label>
                            <input id="reason" name="reason" type="text" value="{{ old('reason') }}" class="w-full rounded-lg border px-3 py-2" x-bind:required="decision === 'tolak'" placeholder="Wajib bila menolak">
                        </div>
                    </div>

                    <button class="rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Simpan Keputusan</button>
                </form>
            </div>
        @endif

        @if ($transfer->status === \App\Enums\StockTransferStatus::Disetujui && auth()->user()->can('receive', $transfer))
            <form method="POST" action="{{ route('transfers.receive', $transfer) }}" class="mt-6">
                @csrf
                <button class="rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Terima Transfer</button>
            </form>
        @endif
    </div>
@endsection
