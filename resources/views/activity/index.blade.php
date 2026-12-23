@extends('layouts.app')

@section('title', 'Log Aktivitas | Takana Coffee')

@php
    $actionTone = ['create' => 'green', 'update' => 'amber', 'delete' => 'red', 'receive' => 'brand'];
@endphp

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Log Aktivitas</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Jejak perubahan data. Admin melihat semua pengguna; pengguna lain hanya melihat jejaknya sendiri.</p>
            </div>
            @can('activity.export')
                <x-ui.btn :href="route('exports.download', array_filter(['subject' => 'activity'] + $filters, fn ($value) => $value !== ''))" variant="secondary">Export XLSX</x-ui.btn>
            @endcan
        </div>

        <x-ui.card :padded="false">
            <form method="GET" data-filter="activity"
                  class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 xl:grid-cols-4 xl:items-end sm:p-6">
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
                <div class="flex items-center gap-4 sm:col-span-2 xl:col-span-4">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('activity.index') }}" class="whitespace-nowrap text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                </div>
            </form>

            @if ($logs->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Belum ada aktivitas pada filter ini." description="Ubah rentang tanggal atau model." />
                </div>
            @else
                <x-ui.table :headers="['Waktu', 'Pengguna', 'Aksi', 'Model', 'Deskripsi', ['label' => 'IP', 'mobile' => false], ['label' => 'Detail', 'align' => 'right']]">
                    @foreach ($logs as $log)
                        <tr data-activity-row="{{ $log->id }}">
                            <td class="table-td whitespace-nowrap text-sm tabular-nums">{{ $log->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="table-td">{{ $log->user?->name ?? '-' }}</td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$actionTone[$log->action] ?? 'gray'">{{ $log->actionLabel() }}</x-ui.badge>
                            </td>
                            <td class="table-td whitespace-nowrap text-sm">{{ $log->subjectLabel() }}</td>
                            <td class="table-td text-sm">{{ \Illuminate\Support\Str::limit($log->description, 70) }}</td>
                            <td class="table-td hidden whitespace-nowrap text-sm tabular-nums sm:table-cell">{{ $log->ip }}</td>
                            <td class="table-td whitespace-nowrap text-right">
                                <a href="{{ route('activity.show', $log) }}" class="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="border-t border-coffee-200 p-5 dark:border-gray-800">
                    <x-ui.pagination :paginator="$logs" />
                </div>
            @endif
        </x-ui.card>
    </section>
@endsection
