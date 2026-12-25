@extends('layouts.app')

@section('title', 'Detail Log Aktivitas | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Detail Aktivitas</h1>
                <x-ui.badge tone="brand">{{ $log->actionLabel() }}</x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $log->description }}</p>
        </div>

        <x-ui.card title="Metadata">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-gray-600 dark:text-gray-400">Pengguna</dt>
                    <dd class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ $log->user?->name ?? '-' }} · {{ $log->user?->roleLabel() ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600 dark:text-gray-400">Waktu</dt>
                    <dd class="mt-1 text-sm font-medium tabular-nums text-gray-800 dark:text-white/90">{{ $log->created_at?->format('d/m/Y H:i:s') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600 dark:text-gray-400">Model</dt>
                    <dd class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">
                        {{ $log->subjectLabel() }}@if ($log->subject_id) · #{{ $log->subject_id }}@endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600 dark:text-gray-400">IP</dt>
                    <dd class="mt-1 text-sm font-medium tabular-nums text-gray-800 dark:text-white/90">{{ $log->ip }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card :padded="false" title="Perubahan">
            @if ($changes->total() === 0)
                <p class="p-5 text-sm text-gray-600 dark:text-gray-400">Tidak ada nilai yang tercatat.</p>
            @else
                <x-ui.table :headers="['Kolom', 'Sebelum', 'Sesudah']">
                    @foreach ($changes as $change)
                        <tr>
                            <td class="table-td font-medium">{{ $change['field'] }}</td>
                            <td class="table-td text-sm text-gray-600 dark:text-gray-400">{{ $change['before'] === '' || $change['before'] === null ? '—' : $change['before'] }}</td>
                            <td class="table-td text-sm">{{ $change['after'] === '' || $change['after'] === null ? '—' : $change['after'] }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$changes" />
            @endif
        </x-ui.card>

        <div>
            <x-ui.btn :href="route('activity.index')" variant="secondary">Kembali</x-ui.btn>
        </div>
    </section>
@endsection
