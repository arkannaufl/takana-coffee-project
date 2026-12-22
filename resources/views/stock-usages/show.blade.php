@extends('layouts.app')

@section('title', 'Detail Pemakaian Stok | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Pemakaian Stok', 'url' => route('staff.stock-usage.index')],
        ['label' => $usage->code],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $usage->code }}</h3>
                <p class="mt-1 text-sm text-gray-500">{{ $usage->usage_date->format('Y-m-d') }} · {{ $usage->branch?->name ?? '-' }} · dicatat oleh {{ $usage->submitter?->name ?? '-' }}</p>
            </div>
            <a href="{{ route('staff.stock-usage.index') }}" class="rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80">Kembali</a>
        </div>

        @if ($usage->note)
            <p class="mt-3 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-200">{{ $usage->note }}</p>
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
                    @foreach ($usage->items as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="px-4 py-2">{{ $row->item?->name ?? '-' }}</td>
                            <td class="px-4 py-2">{{ rtrim(rtrim(number_format((float) $row->qty, 3, ',', '.'), '0'), ',') }} {{ $row->item?->unit->label() }}</td>
                            <td class="px-4 py-2">Rp {{ number_format((float) $row->unit_cost, 0, ',', '.') }}</td>
                            <td class="px-4 py-2">Rp {{ number_format((float) $row->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Total</td>
                        <td class="px-4 py-2 font-semibold text-gray-800 dark:text-white/90">Rp {{ number_format($usage->totalValue(), 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
