@extends('layouts.app')

@section('title', 'Master Barang | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Master Barang</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Harga satuan dihitung dari harga kemasan dibagi qty kemasan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('viewAny', App\Models\Item::class)
                    <x-ui.btn :href="route('exports.download', 'items')" variant="secondary">Export XLSX</x-ui.btn>
                @endcan
                @can('create', App\Models\Item::class)
                    <x-ui.btn :href="route('items.create')">Tambah Barang</x-ui.btn>
                @endcan
            </div>
        </div>

        <x-ui.card :padded="false">
            @if ($items->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Tidak ada barang." description="Tambahkan barang agar pengadaan, stok, dan pemakaian bisa dicatat." />
                </div>
            @else
                <x-ui.table :headers="['Nama', ['label' => 'Harga satuan', 'align' => 'right'], ['label' => 'Status', 'mobile' => false], ['label' => 'Aksi', 'align' => 'right']]">
                    @foreach ($items as $item)
                        <tr data-item-row="{{ $item->id }}">
                            <td class="table-td">
                                <span class="block max-w-[100px] truncate font-medium text-gray-800 sm:max-w-[240px] dark:text-white/90" title="{{ $item->name }}">{{ $item->name }}</span>
                                @php
                                    $qty = (float) $item->package_qty;
                                    $qtyText = rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');
                                @endphp
                                <span class="mt-1 block text-xs text-gray-600 dark:text-gray-400 sm:hidden">
                                    {{ $item->unit->label() }} · min {{ $item->min_stock }}
                                </span>
                                <span class="mt-1 hidden text-xs text-gray-600 sm:block dark:text-gray-400">
                                    {{ $item->unit->label() }} · {{ $qtyText }}/kemasan · Rp {{ number_format((float) $item->package_price, 0, ',', '.') }} · min {{ $item->min_stock }}
                                </span>
                            </td>
                            <td class="table-td table-num whitespace-nowrap tabular-nums">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                            <td class="table-td hidden whitespace-nowrap sm:table-cell">
                                <x-ui.badge :tone="$item->is_active ? 'green' : 'gray'">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                            </td>
                            <td class="table-td whitespace-nowrap text-right">
                                <div class="flex flex-col items-end gap-1 sm:flex-row sm:items-center sm:gap-2">
                                    @can('update', $item)
                                        <a href="{{ route('items.edit', $item) }}" class="inline-flex min-h-6 items-center text-sm font-medium text-brand-700 hover:underline sm:min-h-0 dark:text-brand-300">Ubah</a>
                                    @endcan
                                    @can('delete', $item)
                                        <form method="POST" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm('Hapus barang ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm font-medium text-red-700 hover:underline dark:text-red-300">Hapus</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="border-t border-coffee-200 p-5 dark:border-gray-800">
                    <x-ui.pagination :paginator="$items" />
                </div>
            @endif
        </x-ui.card>
    </section>
@endsection
