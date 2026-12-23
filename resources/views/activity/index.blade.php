@extends('layouts.app')

@section('title', 'Log Aktivitas | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Log Aktivitas'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Log Aktivitas</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Jejak perubahan data. Admin melihat semua pengguna; pengguna lain hanya melihat jejaknya sendiri.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('activity.export')
                    <a href="{{ route('exports.download', array_filter(['subject' => 'activity'] + $filters, fn ($value) => $value !== '')) }}"
                       class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                        Export XLSX
                    </a>
                @endcan
            </div>
        </div>

        <form method="GET" class="mt-4 flex flex-wrap items-end gap-3">
            <x-ui.form-input id="from" name="from" type="date" label="Dari tanggal" :value="$filters['from'] ?? null" />
            <x-ui.form-input id="to" name="to" type="date" label="Sampai tanggal" :value="$filters['to'] ?? null" />

            <x-ui.select id="subject_type" name="subject_type" label="Model"
                         :options="['' => 'Semua model'] + \App\Models\ActivityLog::subjectLabels()"
                         :selected="$filters['subject_type'] ?? null" />

            @if (auth()->user()->role === 'admin')
                <x-ui.select id="user_id" name="user_id" label="Pengguna"
                             :options="['' => 'Semua pengguna'] + $users"
                             :selected="$filters['user_id'] ?? null" />
            @endif

            <button class="h-11 rounded-lg bg-brand-300 px-4 text-sm text-white">Filter</button>
            <a href="{{ route('activity.index') }}"
               class="inline-flex h-11 items-center rounded-lg bg-gray-200 px-4 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                Reset
            </a>
        </form>

        @if ($logs->isEmpty())
            <p class="mt-4 text-gray-500 dark:text-gray-400">Belum ada aktivitas pada filter ini.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Waktu</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Pengguna</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Model</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Deskripsi</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">IP</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                    {{ $log->created_at?->format('Y-m-d H:i:s') ?? '-' }}
                                </td>
                                <td class="px-4 py-2">{{ $log->user?->name ?? '-' }}</td>
                                <td class="px-4 py-2">
                                    @php($aksi = $log->action)
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-xs font-medium',
                                        'bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-400' => $aksi === 'create',
                                        'bg-yellow-100 text-yellow-700 dark:bg-yellow-500/10 dark:text-yellow-400' => $aksi === 'update',
                                        'bg-red-100 text-red-700 dark:bg-red-500/10 dark:text-red-400' => $aksi === 'delete',
                                        'bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400' => $aksi === 'receive',
                                        'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' => ! in_array($aksi, ['create', 'update', 'delete', 'receive'], true),
                                    ])>{{ $log->actionLabel() }}</span>
                                </td>
                                <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300">{{ $log->subjectLabel() }}</td>
                                <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300">{{ $log->description }}</td>
                                <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300">{{ $log->ip }}</td>
                                <td class="px-4 py-2 text-right">
                                    <a href="{{ route('activity.show', $log) }}" class="text-sm text-brand-600 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $logs->links() }}
        @endif
    </div>
@endsection
