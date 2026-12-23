@extends('layouts.app')

@section('title', 'Master Barang | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Master Barang'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Master Barang</h3>
            <div class="flex items-center gap-2">
                @can('create', App\Models\Item::class)
                    <a href="{{ route('items.create') }}" class="inline-flex items-center rounded-lg bg-brand-500 px-3 py-2 text-sm font-medium text-white hover:bg-brand-600">
                        <svg class="mr-1 size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah Barang
                    </a>
                @endcan
                @can('viewAny', App\Models\Item::class)
                    <a href="{{ route('exports.download', 'items') }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                        Export XLSX
                    </a>
                @endcan
            </div>
        </div>

        @if ($items->isEmpty())
            <p class="mt-4 text-gray-500">Tidak ada barang.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Nama</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Satuan</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Qty / Kemasan</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Harga Kemasan</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Harga Satuan</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Stok Minimal</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Aktif</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                        @foreach ($items as $item)
                            <tr>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $item->name }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $item->unit->label() }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $item->package_qty }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ number_format((float) $item->package_price, 2, ',', '.') }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ number_format((float) $item->unit_price, 2, ',', '.') }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $item->min_stock }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $item->is_active ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-2 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        @can('update', $item)
                                            <a href="{{ route('items.edit', $item) }}" class="text-sm text-brand-600 hover:underline">Ubah</a>
                                        @endcan
                                        @can('delete', $item)
                                            <form method="POST" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm('Hapus barang ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
