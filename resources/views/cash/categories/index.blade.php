@extends('layouts.app')

@section('title', 'Kategori Pengeluaran | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Kategori Pengeluaran</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Kategori sistem dilindungi: kode tidak bisa diubah, tidak bisa dinonaktifkan, tidak bisa dihapus.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('expenseCategory.manage')
                    <x-ui.btn :href="route('cash.categories.create')">Tambah Kategori</x-ui.btn>
                @endcan
                @can('expenseCategory.viewAny')
                    <x-ui.btn :href="route('exports.download', 'expense_categories')" variant="secondary">Export XLSX</x-ui.btn>
                @endcan
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-ui.card :padded="false">
            @if ($categories->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Belum ada kategori pengeluaran." description="Kategori dipakai untuk mengelompokkan kas keluar." />
                </div>
            @else
                <x-ui.table :headers="['Kode', 'Nama', 'Sistem', 'Aktif', 'Aksi']">
                    @foreach ($categories as $category)
                        <tr data-category-row="{{ $category->id }}">
                            <td class="table-td whitespace-nowrap tabular-nums">{{ $category->code }}</td>
                            <td class="table-td font-medium text-gray-800 dark:text-white/90">{{ $category->name }}</td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$category->is_system ? 'brand' : 'gray'">{{ $category->is_system ? 'Ya' : 'Tidak' }}</x-ui.badge>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$category->is_active ? 'green' : 'gray'">{{ $category->is_active ? 'Ya' : 'Tidak' }}</x-ui.badge>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                <div class="flex items-center justify-end gap-3">
                                    @can('expenseCategory.manage')
                                        <a href="{{ route('cash.categories.edit', $category) }}" class="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Ubah</a>
                                        @unless ($category->is_system)
                                            <form method="POST" action="{{ route('cash.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-medium text-red-700 hover:underline dark:text-red-300">Hapus</button>
                                            </form>
                                        @endunless
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="border-t border-coffee-200 p-5 dark:border-gray-800">
                    <x-ui.pagination :paginator="$categories" />
                </div>
            @endif
        </x-ui.card>
    </section>
@endsection
