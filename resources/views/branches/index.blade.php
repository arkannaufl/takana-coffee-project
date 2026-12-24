@extends('layouts.app')

@section('title', 'Master Cabang | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Master Cabang</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Radius dan koordinat dipakai sebagai geofence presensi staf.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('viewAny', App\Models\Branch::class)
                    <x-ui.btn :href="route('exports.download', 'branches')" variant="secondary">Export XLSX</x-ui.btn>
                @endcan
                @can('create', App\Models\Branch::class)
                    <x-ui.btn :href="route('branches.create')">Tambah Cabang</x-ui.btn>
                @endcan
            </div>
        </div>

        <x-ui.card :padded="false">
            @if ($branches->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Tidak ada cabang." description="Tambahkan cabang agar presensi dan jadwal punya titik acuan." />
                </div>
            @else
                <x-ui.table :headers="['Nama', ['label' => 'Alamat', 'mobile' => false], ['label' => 'Koordinat', 'mobile' => false], 'Status', ['label' => 'Aksi', 'align' => 'right']]">
                    @foreach ($branches as $branch)
                        <tr data-branch-row="{{ $branch->id }}">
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
                                <div class="flex flex-col items-end gap-1 sm:flex-row sm:items-center sm:gap-2">
                                    @can('update', $branch)
                                        <a href="{{ route('branches.edit', $branch) }}" class="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Ubah</a>
                                    @endcan
                                    @can('delete', $branch)
                                        <form method="POST" action="{{ route('branches.destroy', $branch) }}" onsubmit="return confirm('Hapus cabang ini?')">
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
                    <x-ui.pagination :paginator="$branches" />
                </div>
            @endif
        </x-ui.card>
    </section>
@endsection
