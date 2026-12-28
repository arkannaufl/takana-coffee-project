@extends('layouts.app')

@section('title', 'Master Cabang | Takana Coffee')

@section('content')
    @php
        // Izin hapus dicek sekali di depan supaya checkbox & tombol massal konsisten.
        $bisaHapus = (bool) auth()->user()?->can('delete', new App\Models\Branch);
    @endphp
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Master Cabang</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Radius dan koordinat dipakai sebagai geofence presensi staf.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.stat-inline :count="$branches->total()" label="cabang terdaftar" icon="branch" />
            </div>
        </div>

        <x-ui.card :padded="false">
            <x-ui.table-toolbar :count="$branches->total()" label="cabang" :search="route('branches.index')"
                                description="Daftar cabang Takana Coffee beserta alamat dan kontaknya.">
                @if ($bisaHapus)
                    <x-ui.bulk-delete form-id="bulk-hapus-branches" :action="route('branches.bulk-destroy')" />
                @endif
                @can('viewAny', App\Models\Branch::class)
                    <x-ui.export-excel :href="route('exports.download', ['subject' => 'branches']).(request()->getQueryString() ? '?'.request()->getQueryString() : '')" variant="secondary" />
                @endcan
                @can('create', App\Models\Branch::class)
                    <x-ui.btn type="button" data-modal-open="cabang-modal" data-url="{{ route('branches.store') }}" data-title="Tambah Cabang">Tambah Cabang</x-ui.btn>
                @endcan
            </x-ui.table-toolbar>

            @if ($branches->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="orang" title="Tidak ada cabang." description="Tambahkan cabang agar presensi dan jadwal punya titik acuan." />
                </div>
            @else
                <x-ui.table :selectable="$bisaHapus" :headers="['Nama', ['label' => 'Alamat', 'mobile' => false], ['label' => 'Koordinat', 'mobile' => false], 'Status', ['label' => 'Aksi', 'align' => 'right']]">
                    @foreach ($branches as $branch)
                        <tr data-branch-row="{{ $branch->id }}">
                            @if ($bisaHapus)
                                <td class="table-td w-12">
                                    <x-ui.checkbox name="ids[]" value="{{ $branch->id }}" form="bulk-hapus-branches" data-bulk-item aria-label="Pilih data" />
                                </td>
                            @endif
                            <td class="table-td">
                                <span class="block max-w-[150px] truncate font-medium text-gray-800 dark:text-white/90 sm:max-w-[170px]" title="{{ $branch->name }}">{{ $branch->name }}</span>
                            </td>
                            <td class="table-td hidden text-sm sm:table-cell">
                                <span class="block max-w-[220px] truncate" title="{{ $branch->address }}">{{ $branch->address }}</span>
                            </td>
                            <td class="table-td hidden whitespace-nowrap text-sm tabular-nums sm:table-cell">
                                {{ number_format((float) $branch->latitude, 4, ',', '.') }}, {{ number_format((float) $branch->longitude, 4, ',', '.') }}
                                <span class="mt-1 block text-xs text-gray-600 dark:text-gray-400">radius {{ $branch->radius_m }} m</span>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$branch->is_active ? 'green' : 'gray'">{{ $branch->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                            </td>
                            <td class="table-td whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    @can('update', $branch)
                                        <x-ui.icon-action icon="edit" label="Ubah cabang {{ $branch->name }}"
                                                          data-modal-open="cabang-modal"
                                                          data-url="{{ route('branches.update', $branch) }}"
                                                          data-method="PUT"
                                                          data-title="Ubah Cabang"
                                                          data-fields="{{ json_encode([
                                                              'name' => $branch->name,
                                                              'address' => $branch->address,
                                                              'latitude' => (string) $branch->latitude,
                                                              'longitude' => (string) $branch->longitude,
                                                              'radius_m' => (string) $branch->radius_m,
                                                              'is_active' => (bool) $branch->is_active,
                                                          ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}" />
                                    @endcan
                                    @can('delete', $branch)
                                        <x-ui.icon-action icon="trash" tone="danger" label="Hapus cabang {{ $branch->name }}"
                                                          data-modal-open="hapus-modal"
                                                          data-hapus="{{ route('branches.destroy', $branch) }}"
                                                          data-name="{{ $branch->name }}" />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$branches" />
            @endif
        </x-ui.card>
    </section>

    @php
        // Modal hapus hanya dirender bila aktor memang boleh menghapus salah satu baris.
        $adaHapus = $branches->contains(fn ($baris) => auth()->user()->can('delete', $baris));
    @endphp

    @can('create', App\Models\Branch::class)
        <x-ui.form-modal id="cabang-modal" title="Tambah Cabang" description="Koordinat dan radius dipakai untuk memvalidasi lokasi presensi staf."
                         :action="route('branches.store')" :auto-open="$errors->any()">
            @include('branches._fields', ['branch' => new App\Models\Branch])
        </x-ui.form-modal>
    @endcan

    @if ($adaHapus)
        <x-ui.delete-modal id="hapus-modal" title="Hapus cabang ini?" description="Cabang yang dihapus tidak dapat dikembalikan." />
    @endif
@endsection
