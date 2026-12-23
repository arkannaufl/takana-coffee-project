@extends('layouts.app')

@section('title', 'Jadwal Shift | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Shift</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">Shift dipakai sebagai pilihan jadwal staf dan acuan presensi.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('create', App\Models\Shift::class)
                    <x-ui.btn :href="route('shifts.create')">Tambah Shift</x-ui.btn>
                @endcan
                @can('viewAny', App\Models\Shift::class)
                    <x-ui.btn :href="route('exports.download', 'shifts')" variant="secondary">Export XLSX</x-ui.btn>
                @endcan
            </div>
        </div>

        <x-ui.card :padded="false">
            @if ($shifts->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Belum ada shift." description="Tambahkan shift pagi, siang, atau malam terlebih dahulu." />
                </div>
            @else
                <x-ui.table :headers="['Nama', 'Jam mulai', 'Jam selesai', 'Lewat tengah malam', 'Aksi']">
                    @foreach ($shifts as $shift)
                        <tr data-shift-row="{{ $shift->id }}">
                            <td class="table-td font-medium text-gray-800 dark:text-white/90">{{ $shift->name }}</td>
                            <td class="table-td whitespace-nowrap tabular-nums">{{ substr($shift->start_time, 0, 5) }}</td>
                            <td class="table-td whitespace-nowrap tabular-nums">{{ substr($shift->end_time, 0, 5) }}</td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$shift->crosses_midnight ? 'amber' : 'gray'">{{ $shift->crosses_midnight ? 'Ya' : 'Tidak' }}</x-ui.badge>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                <div class="flex items-center justify-end gap-3">
                                    @can('update', $shift)
                                        <a href="{{ route('shifts.edit', $shift) }}" class="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Ubah</a>
                                    @endcan
                                    @can('delete', $shift)
                                        <form method="POST" action="{{ route('shifts.destroy', $shift) }}" onsubmit="return confirm('Hapus shift ini?')">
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
                    <x-ui.pagination :paginator="$shifts" />
                </div>
            @endif
        </x-ui.card>
    </section>
@endsection
