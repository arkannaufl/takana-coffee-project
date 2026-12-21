@extends('layouts.app')

@section('title', 'Jadwal Shift | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Jadwal Shift'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Shift</h3>
            <div class="flex items-center gap-2">
                @can('create', App\Models\Shift::class)
                    <a href="{{ route('shifts.create') }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">
                        Tambah Shift
                    </a>
                @endcan
                @can('viewAny', App\Models\Shift::class)
                    <a href="{{ route('exports.download', 'shifts') }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                        Export XLSX
                    </a>
                @endcan
            </div>
        </div>

        @if ($shifts->isEmpty())
            <p class="mt-4 text-gray-500">Belum ada shift.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Nama</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Jam Mulai</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Jam Selesai</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Lewat Tengah Malam</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                        @foreach ($shifts as $shift)
                            <tr>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $shift->name }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ substr($shift->start_time, 0, 5) }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ substr($shift->end_time, 0, 5) }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $shift->crosses_midnight ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-2 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        @can('update', $shift)
                                            <a href="{{ route('shifts.edit', $shift) }}" class="text-sm text-brand-600 hover:underline">Ubah</a>
                                        @endcan
                                        @can('delete', $shift)
                                            <form method="POST" action="{{ route('shifts.destroy', $shift) }}" onsubmit="return confirm('Hapus shift ini?')">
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

            <div class="mt-4">{{ $shifts->links() }}</div>
        @endif
    </div>
@endsection
