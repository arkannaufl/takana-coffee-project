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
                    <x-ui.btn type="button" data-modal-open="barang-modal" data-url="{{ route('items.store') }}" data-title="Tambah Barang">Tambah Barang</x-ui.btn>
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
                                <div class="inline-flex items-center justify-end gap-1">
                                    @can('update', $item)
                                        <x-ui.icon-action icon="edit" label="Ubah barang {{ $item->name }}"
                                                          data-modal-open="barang-modal"
                                                          data-url="{{ route('items.update', $item) }}"
                                                          data-method="PUT"
                                                          data-title="Ubah Barang"
                                                          data-fields="{{ json_encode([
                                                              'name' => $item->name,
                                                              'unit' => $item->unit?->value,
                                                              'package_qty' => (string) $item->package_qty,
                                                              'package_price' => (string) $item->package_price,
                                                              'min_stock' => (string) $item->min_stock,
                                                              'is_active' => (bool) $item->is_active,
                                                          ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}" />
                                    @endcan
                                    @can('delete', $item)
                                        <x-ui.icon-action icon="trash" tone="danger" label="Hapus barang {{ $item->name }}"
                                                          data-modal-open="hapus-modal"
                                                          data-hapus="{{ route('items.destroy', $item) }}"
                                                          data-name="{{ $item->name }}" />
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

    @php
        // Modal hapus hanya dirender bila aktor memang boleh menghapus salah satu baris.
        $adaHapus = $items->contains(fn ($baris) => auth()->user()->can('delete', $baris));
    @endphp

    @can('create', App\Models\Item::class)
        <x-ui.form-modal id="barang-modal" title="Tambah Barang" description="Harga satuan dihitung otomatis dari harga kemasan dibagi qty kemasan."
                         :action="route('items.store')" :auto-open="$errors->any()">
            @include('items._fields', ['item' => new App\Models\Item])
        </x-ui.form-modal>
    @endcan

    @if ($adaHapus)
        <x-ui.delete-modal id="hapus-modal" title="Hapus barang ini?" description="Barang yang dihapus tidak dapat dikembalikan." />
    @endif
@endsection
