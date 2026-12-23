@extends('layouts.app')

@section('title', 'Detail Log Aktivitas | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Log Aktivitas', 'url' => route('activity.index')],
        ['label' => 'Detail'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Detail Aktivitas</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $log->description }}</p>
            </div>
            <a href="{{ route('activity.index') }}" class="text-sm text-brand-600 hover:underline">Kembali</a>
        </div>

        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Pengguna</dt>
                <dd class="text-sm font-medium text-gray-800 dark:text-white/90">
                    {{ $log->user?->name ?? '-' }} &middot; {{ $log->user?->roleLabel() ?? '-' }}
                </dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Waktu</dt>
                <dd class="text-sm font-medium text-gray-800 dark:text-white/90">{{ $log->created_at?->format('Y-m-d H:i:s') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Aksi</dt>
                <dd class="text-sm font-medium text-gray-800 dark:text-white/90">{{ $log->actionLabel() }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Model</dt>
                <dd class="text-sm font-medium text-gray-800 dark:text-white/90">
                    {{ $log->subjectLabel() }} @if ($log->subject_id) &middot; #{{ $log->subject_id }} @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">IP</dt>
                <dd class="text-sm font-medium text-gray-800 dark:text-white/90">{{ $log->ip }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Deskripsi</dt>
                <dd class="text-sm font-medium text-gray-800 dark:text-white/90">{{ $log->description }}</dd>
            </div>
        </dl>

        <div class="mt-6">
            <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90">Perubahan</h4>

            @php($changes = $log->changes())

            @if ($changes === [])
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Tidak ada nilai yang tercatat.</p>
            @else
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full table-auto border-collapse">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kolom</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Sebelum</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Sesudah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($changes as $change)
                                <tr class="border-b border-gray-100 dark:border-gray-800">
                                    <td class="px-4 py-2 text-sm font-medium">{{ $change['field'] }}</td>
                                    <td class="px-4 py-2 text-sm whitespace-pre-line text-gray-600 dark:text-gray-300">{{ $change['before'] }}</td>
                                    <td class="px-4 py-2 text-sm whitespace-pre-line text-gray-600 dark:text-gray-300">{{ $change['after'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
