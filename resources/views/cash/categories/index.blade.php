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
                    <x-ui.btn type="button" data-modal-open="kategori-modal" data-url="{{ route('cash.categories.store') }}" data-title="Tambah Kategori">Tambah Kategori</x-ui.btn>
                @endcan
                @can('expenseCategory.viewAny')
                    <x-ui.btn :href="route('exports.download', 'expense_categories')" variant="secondary">Export XLSX</x-ui.btn>
                @endcan
            </div>
        </div>

        <x-ui.card :padded="false">
            @if ($categories->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Belum ada kategori pengeluaran." description="Kategori dipakai untuk mengelompokkan kas keluar." />
                </div>
            @else
                <x-ui.table :headers="['Kode', 'Nama', 'Sistem', 'Aktif', ['label' => 'Aksi', 'align' => 'right']]">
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
                            <td class="table-td whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    @can('expenseCategory.manage')
                                        <x-ui.icon-action icon="edit" label="Ubah kategori {{ $category->name }}"
                                                          data-modal-open="kategori-modal"
                                                          data-url="{{ route('cash.categories.update', $category) }}"
                                                          data-method="PUT"
                                                          data-title="Ubah Kategori"
                                                          data-fields="{{ json_encode([
                                                              'code' => $category->code,
                                                              'name' => $category->name,
                                                              'is_active' => (bool) $category->is_active,
                                                          ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}" />
                                        @unless ($category->is_system)
                                            <x-ui.icon-action icon="trash" tone="danger" label="Hapus kategori {{ $category->name }}"
                                                              data-modal-open="hapus-modal"
                                                              data-hapus="{{ route('cash.categories.destroy', $category) }}"
                                                              data-name="{{ $category->name }}" />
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

    @php
        // Kategori sistem tidak boleh dihapus, jadi modal hapus hanya dirender bila ada baris biasa.
        $adaHapus = $categories->contains(fn ($baris) => ! $baris->is_system);
    @endphp

    @can('expenseCategory.manage')
        <x-ui.form-modal id="kategori-modal" title="Tambah Kategori" description="Kode kategori dipakai pada rekap laporan, jadi harus unik."
                         :action="route('cash.categories.store')" :auto-open="$errors->any()">
            @include('cash.categories._fields', ['category' => new App\Models\ExpenseCategory])
        </x-ui.form-modal>
    @endcan

    @if ($adaHapus)
        <x-ui.delete-modal id="hapus-modal" title="Hapus kategori ini?" description="Kategori sistem tidak dapat dihapus; kategori biasa yang dihapus tidak dapat dikembalikan." />
    @endif
@endsection
