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
                <x-ui.stat-inline :count="$items->total()" label="barang dalam katalog" icon="item" />
                @can('viewAny', App\Models\Item::class)
                    <x-ui.btn :href="route('exports.download', 'items')" variant="secondary">Export XLSX</x-ui.btn>
                @endcan
            </div>
        </div>

        <x-ui.card :padded="false">
            <x-ui.table-toolbar :count="$items->total()" label="barang" :search="route('items.index')"
                                description="Kelola katalog bahan baku, kemasan, dan perlengkapan.">
                @can('create', App\Models\Item::class)
                    <x-ui.btn type="button" data-modal-open="barang-modal" data-url="{{ route('items.store') }}" data-title="Tambah Barang">Tambah Barang</x-ui.btn>
                @endcan
            </x-ui.table-toolbar>

            @if ($items->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Tidak ada barang." description="Tambahkan barang agar pengadaan, stok, dan pemakaian bisa dicatat." />
                </div>
            @else
                @php
                    $bisaHapus = $items->isNotEmpty() && auth()->user()?->can('delete', $items->first());
                @endphp
                <x-ui.table :selectable="$bisaHapus" :headers="['Nama', ['label' => 'Satuan', 'mobile' => false], ['label' => 'Stok minimum', 'align' => 'right', 'mobile' => false], ['label' => 'Harga beli', 'align' => 'right', 'mobile' => false], ['label' => 'Status', 'align' => 'center', 'mobile' => false], ['label' => 'Aksi', 'align' => 'right']]">
                    @foreach ($items as $item)
                        <tr data-item-row="{{ $item->id }}">
                            <td class="table-td w-10 pr-0">
                                <input type="checkbox" name="ids[]" value="{{ $item->id }}" form="bulk-hapus-items" data-bulk-item aria-label="Pilih baris"
                                       class="size-4 rounded border-coffee-300 text-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-900">
                            </td>
                            <td class="table-td">
                                <span class="block max-w-[100px] truncate font-medium text-gray-800 sm:max-w-[240px] dark:text-white/90" title="{{ $item->name }}">{{ $item->name }}</span>
                                @php
                                    $qty = (float) $item->package_qty;
                                    $qtyText = rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');
                                @endphp
                                <span class="mt-1 block text-xs text-gray-600 dark:text-gray-400 sm:hidden">
                                    {{ $item->unit->label() }} · min {{ rtrim(rtrim(number_format((float) $item->min_stock, 3, ',', '.'), '0'), ',') }}
                                </span>
                                <span class="mt-1 hidden text-xs text-gray-600 sm:block dark:text-gray-400">
                                    {{ $item->unit->label() }} · {{ $qtyText }}/kemasan · Rp {{ number_format((float) $item->package_price, 0, ',', '.') }} · min {{ rtrim(rtrim(number_format((float) $item->min_stock, 3, ',', '.'), '0'), ',') }}
                                </span>
                            </td>
                            <td class="table-td hidden whitespace-nowrap sm:table-cell">{{ $item->unit->label() }}</td>
                            <td class="table-td table-num hidden whitespace-nowrap tabular-nums sm:table-cell">{{ rtrim(rtrim(number_format((float) $item->min_stock, 3, ',', '.'), '0'), ',') }}</td>
                            <td class="table-td table-num hidden whitespace-nowrap tabular-nums sm:table-cell">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                            <td class="table-td hidden whitespace-nowrap text-center sm:table-cell">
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
                @if ($bisaHapus)
<div class="flex items-center justify-end gap-2 border-t border-coffee-200 px-5 py-3 dark:border-gray-800">
                    <x-ui.btn type="submit" form="bulk-hapus-items" data-bulk-submit disabled variant="secondary">
                        Hapus terpilih (<span data-bulk-count>0</span>)
                    </x-ui.btn>
                </div>
                <form id="bulk-hapus-items" method="POST" action="{{ route('items.bulk-destroy') }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
                @endif

                <x-ui.pagination :paginator="$items" />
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
