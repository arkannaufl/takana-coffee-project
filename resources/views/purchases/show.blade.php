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
                </tfoot>
            </table>
        </div>
    </div>
@endsection
