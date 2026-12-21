@extends('layouts.app')

@section('title', 'Jadwal Staf | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Jadwal Staf'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Jadwal Staf</h3>
            <div class="flex gap-2">
                @can('create', App\Models\ShiftSchedule::class)
                    <a href="{{ route('schedules.create') }}" class="rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white">Tambah Jadwal</a>
                @endcan
                @can('viewAny', App\Models\ShiftSchedule::class)
                    <a href="{{ route('exports.download', 'schedules') }}" class="rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800">Export XLSX</a>
                @endcan
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full table-auto border-collapse">
                <thead><tr class="bg-gray-50 dark:bg-gray-800">
                    <th class="px-4 py-2 text-left text-sm">Tanggal</th>
                    <th class="px-4 py-2 text-left text-sm">Staf/Manager</th>
                    <th class="px-4 py-2 text-left text-sm">Cabang</th>
                    <th class="px-4 py-2 text-left text-sm">Shift</th>
                    <th class="px-4 py-2 text-left text-sm">Jam</th>
                    <th class="px-4 py-2 text-right text-sm">Aksi</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($schedules as $schedule)
                        <tr>
                            <td class="px-4 py-2 text-sm">{{ $schedule->work_date->format('Y-m-d') }}</td>
                            <td class="px-4 py-2 text-sm">{{ $schedule->user->name }}</td>
                            <td class="px-4 py-2 text-sm">{{ $schedule->branch?->name ?? 'Tanpa cabang' }}</td>
                            <td class="px-4 py-2 text-sm">{{ $schedule->shift->name }}</td>
                            <td class="px-4 py-2 text-sm">{{ substr($schedule->shift->start_time, 0, 5) }}–{{ substr($schedule->shift->end_time, 0, 5) }}</td>
                            <td class="px-4 py-2 text-right">
                                @can('update', $schedule)<a href="{{ route('schedules.edit', $schedule) }}" class="text-sm text-brand-600">Ubah</a>@endcan
                                @can('delete', $schedule)
                                    <form class="ml-2 inline" method="POST" action="{{ route('schedules.destroy', $schedule) }}">@csrf @method('DELETE')<button class="text-sm text-red-600">Hapus</button></form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-4 text-sm text-gray-500">Tidak ada jadwal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $schedules->links() }}</div>
    </div>
@endsection
