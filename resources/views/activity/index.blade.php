@extends('layouts.app')

@section('title', 'Log Aktivitas | Takana Coffee')

@php
    $actionTone = ['create' => 'green', 'update' => 'amber', 'delete' => 'red', 'receive' => 'brand'];
@endphp

@section('content')
    <section class="space-y-6">
        {{-- Judul polos seperti demo: judul + deskripsi, aksi di kanan. --}}
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-800 dark:text-white/90">Log Aktivitas</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">Jejak perubahan data. Admin melihat semua pengguna; pengguna lain hanya melihat jejaknya sendiri.</p>
            </div>
        </div>

        {{-- Dua kartu ringkasan seperti demo (jumlah aktivitas & pengguna tercatat). --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <article class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-coffee-card">
                <p class="text-sm text-gray-500 dark:text-gray-400">Aktivitas tercatat</p>
                <p data-stat-aktivitas class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90">{{ number_format($ringkasan['aktivitas'], 0, ',', '.') }}</p>
            </article>
            <article class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-coffee-card">
                <p class="text-sm text-gray-500 dark:text-gray-400">Pengguna tercatat</p>
                <p data-stat-pengguna class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90">{{ number_format($ringkasan['pengguna'], 0, ',', '.') }}</p>
            </article>
        </div>

        <div class="overflow-clip rounded-2xl border border-coffee-200 bg-coffee-100 dark:border-coffee-800 dark:bg-coffee-card">
            <form method="GET" data-filter="activity"
                  class="flex flex-col gap-4 border-b border-coffee-200 p-5 dark:border-gray-800 sm:p-6 xl:flex-row xl:items-end xl:justify-between">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:flex xl:items-end">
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
                </div>
                <div class="flex flex-wrap items-center gap-3 xl:justify-end">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('activity.index') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                    @can('activity.export')
                        <x-ui.export-excel :href="route('exports.download', array_filter(['subject' => 'activity'] + $filters, fn ($value) => $value !== ''))" variant="secondary" />
                    @endcan
                </div>
            </form>

            @if ($logs->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="berkas" title="Belum ada aktivitas pada filter ini." description="Ubah rentang tanggal atau model." />
                </div>
            @else
                <x-ui.table :headers="['Waktu', 'Pengguna', 'Aktivitas', ['label' => 'Perubahan', 'mobile' => false], ['label' => 'Aksi', 'align' => 'right']]">
                    @foreach ($logs as $log)
                        @php
                            $changes = $log->changes();
                            $utama = $changes[0] ?? null;
                            $payload = [
                                'aksi' => $log->actionLabel(),
                                'pengguna' => $log->user?->name ?? '-',
                                'peran' => $log->user?->roleLabel() ?? '-',
                                'waktu' => $log->created_at?->format('d/m/Y H:i:s') ?? '-',
                                'model' => $log->subjectLabel().($log->subject_id ? ' · #'.$log->subject_id : ''),
                                'ip' => $log->ip ?: '-',
                                'deskripsi' => $log->description,
                                'changes' => $changes,
                            ];
                        @endphp
                        <tr data-activity-row="{{ $log->id }}">
                            <td class="table-td whitespace-nowrap text-sm text-gray-500 tabular-nums dark:text-gray-400">{{ $log->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="table-td min-w-48">
                                <p class="font-medium text-gray-800 dark:text-white/90">{{ $log->user?->name ?? '-' }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <x-ui.badge tone="brand">{{ $log->user?->roleLabel() ?? '-' }}</x-ui.badge>
                                    @if ($log->user?->branch?->name)
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $log->user->branch->name }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="table-td min-w-56">
                                <p class="font-medium text-gray-800 dark:text-white/90">{{ $log->actionLabel() }}</p>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($log->description, 70) }}</p>
                            </td>
                            <td class="table-td hidden min-w-52 sm:table-cell">
                                @if ($utama === null)
                                    <span class="text-sm text-gray-500 dark:text-gray-400">Tanpa perubahan nilai</span>
                                @else
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $utama['field'] }}@if (count($changes) > 1) · +{{ count($changes) - 1 }} lainnya @endif</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                        <span class="text-gray-500 line-through dark:text-gray-400">{{ $utama['before'] }}</span>
                                        <span aria-hidden="true" class="text-gray-400">&rarr;</span>
                                        <span class="font-medium text-gray-800 dark:text-white/90">{{ $utama['after'] }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="table-td whitespace-nowrap text-right">
                                <button type="button" data-modal-open="activity-detail" data-detail="{{ json_encode($payload) }}"
                                        aria-label="Detail aktivitas {{ $log->description }}"
                                        class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-3 text-sm font-medium transition-colors">Detail</button>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$logs" />
            @endif
        </div>
    </section>

    {{-- Detail baris tampil sebagai modal, bukan halaman sendiri. --}}
    <x-ui.modal id="activity-detail" title="Detail Aktivitas" description="Rincian jejak perubahan data.">
        <div class="mt-5 space-y-5">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-gray-600 dark:text-gray-400">Pengguna</dt>
                    <dd class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">
                        <span data-detail-field="pengguna">-</span> · <span data-detail-field="peran">-</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600 dark:text-gray-400">Waktu</dt>
                    <dd data-detail-field="waktu" class="mt-1 text-sm font-medium tabular-nums text-gray-800 dark:text-white/90">-</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600 dark:text-gray-400">Model</dt>
                    <dd data-detail-field="model" class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">-</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600 dark:text-gray-400">IP</dt>
                    <dd data-detail-field="ip" class="mt-1 text-sm font-medium tabular-nums text-gray-800 dark:text-white/90">-</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-sm text-gray-600 dark:text-gray-400">Aktivitas</dt>
                    <dd class="mt-1 flex flex-wrap items-center gap-2 text-sm text-gray-800 dark:text-white/90">
                        <span data-detail-field="aksi" class="inline-flex whitespace-nowrap rounded-full bg-brand-100 px-2.5 py-1 text-xs font-medium text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">-</span>
                        <span data-detail-field="deskripsi" class="text-gray-600 dark:text-gray-400">-</span>
                    </dd>
                </div>
            </dl>

            <div class="overflow-hidden rounded-xl border border-coffee-200 dark:border-gray-800">
                <p class="border-b border-coffee-200 bg-coffee-50 px-4 py-3 text-sm font-semibold text-gray-800 dark:border-gray-800 dark:bg-gray-800/60 dark:text-white/90">Perubahan</p>
                <div class="max-h-64 overflow-y-auto">
                    <table class="w-full text-left">
                        <thead class="bg-coffee-50 dark:bg-white/[0.03]">
                            <tr>
                                <th scope="col" class="table-th">Kolom</th>
                                <th scope="col" class="table-th">Sebelum</th>
                                <th scope="col" class="table-th">Sesudah</th>
                            </tr>
                        </thead>
                        <tbody data-detail-changes class="divide-y divide-coffee-200 dark:divide-gray-800"></tbody>
                    </table>
                </div>
                <p data-detail-empty class="hidden px-4 py-4 text-sm text-gray-600 dark:text-gray-400">Tidak ada nilai yang tercatat.</p>
            </div>
        </div>
    </x-ui.modal>
@endsection
