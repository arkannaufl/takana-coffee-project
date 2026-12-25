@extends('layouts.app')

@section('title', 'Detail Pemakaian Stok | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-start sm:justify-between sm:p-6">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">Pemakaian stok</p>
                <h1 class="mt-1 text-lg font-semibold text-gray-800 dark:text-white/90">{{ $usage->code }}</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ $usage->usage_date->format('d/m/Y') }} · {{ $usage->branch?->name ?? 'Tanpa cabang' }} · dicatat oleh {{ $usage->submitter?->name ?? '—' }}
                </p>
            </div>
            <x-ui.btn :href="route('staff.stock-usage.index')" variant="secondary">Kembali</x-ui.btn>
        </div>

        <div data-card="usage-summary" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Baris barang</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">{{ $usage->items->count() }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Total nilai</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format($usage->totalValue(), 0, ',', '.') }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-600 dark:text-gray-400">Cabang</p>
                <p class="mt-3 text-sm font-semibold text-gray-800 dark:text-white/90">{{ $usage->branch?->name ?? '—' }}</p>
            </x-ui.card>
        </div>

        @if ($usage->note)
            <x-ui.card title="Catatan">
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $usage->note }}</p>
            </x-ui.card>
        @endif

        <x-ui.card :padded="false" title="Rincian barang">
            <x-ui.table :headers="['Barang', 'Qty', 'Harga satuan', 'Subtotal']">
                @foreach ($items as $row)
                    <tr>
                        <td class="table-td">
                            <p class="font-medium text-gray-800 dark:text-white/90">{{ $row->item?->name ?? '—' }}</p>
                            <p class="text-xs text-gray-600 dark:text-gray-400">{{ $row->item?->unit->label() }}</p>
                        </td>
                        <td class="table-td table-num tabular-nums">{{ rtrim(rtrim(number_format((float) $row->qty, 3, ',', '.'), '0'), ',') }}</td>
                        <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row->unit_cost, 0, ',', '.') }}</td>
                        <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </x-ui.table>

            <x-ui.pagination :paginator="$items" />

            <div class="flex items-center justify-between border-t border-coffee-200 p-5 dark:border-gray-800">
                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total</p>
                <p class="text-lg font-semibold tabular-nums text-gray-800 dark:text-white/90">Rp {{ number_format($usage->totalValue(), 0, ',', '.') }}</p>
            </div>
        </x-ui.card>
    </section>
@endsection
