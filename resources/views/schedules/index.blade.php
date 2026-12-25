@extends('layouts.app')

@section('title', 'Jadwal Staf | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Jadwal Staf</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Satu staf satu shift per tanggal. Bentrok jadwal ditolak sistem.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.stat-inline :count="$schedules->total()" label="jadwal tersusun" icon="calendar" />
                @can('create', App\Models\ShiftSchedule::class)
                    <x-ui.btn type="button" data-modal-open="jadwal-modal" data-url="{{ route('schedules.store') }}" data-title="Tambah Jadwal">Tambah Jadwal</x-ui.btn>
                @endcan
                @can('viewAny', App\Models\ShiftSchedule::class)
                    <x-ui.btn :href="route('exports.download', 'schedules')" variant="secondary">Export XLSX</x-ui.btn>
                @endcan
                <x-ui.btn :href="route('shift-swaps.index')" variant="secondary">Tukar Shift</x-ui.btn>
            </div>
        </div>

        <x-ui.card :padded="false">
            <form method="GET" data-filter="schedules"
                  class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 xl:grid-cols-5 xl:items-end sm:p-6">
                <x-ui.form-input id="q" name="q" label="Cari" :value="request('q')" placeholder="Nama staf atau shift" />
                <x-ui.form-input id="work_date" name="work_date" type="date" label="Tanggal" :value="request('work_date')" />
                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Cabang</span>
                    <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="flex items-center gap-4 xl:col-span-2">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('schedules.index') }}" class="whitespace-nowrap text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                </div>
            </form>

            @if ($schedules->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Tidak ada jadwal." description="Tambahkan jadwal untuk tanggal dan cabang yang dipilih." />
                </div>
            @else
                <x-ui.table :headers="['Tanggal', 'Staf/Manager', ['label' => 'Cabang', 'mobile' => false], ['label' => 'Shift', 'mobile' => false], ['label' => 'Jam', 'mobile' => false], ['label' => 'Aksi', 'align' => 'right']]">
                    @foreach ($schedules as $schedule)
                        <tr data-schedule-row="{{ $schedule->id }}">
                            <td class="table-td whitespace-nowrap font-medium tabular-nums">{{ $schedule->work_date->format('d/m/Y') }}</td>
                            <td class="table-td">
                                <span class="block">{{ $schedule->user->name }}</span>
                                <span class="mt-1 block sm:hidden">
                                    <x-ui.badge tone="brand">{{ $schedule->shift->name }}</x-ui.badge>
                                </span>
                            </td>
                            <td class="table-td hidden sm:table-cell">{{ $schedule->branch?->name ?? 'Tanpa cabang' }}</td>
                            <td class="table-td hidden whitespace-nowrap sm:table-cell">
                                <x-ui.badge tone="brand">{{ $schedule->shift->name }}</x-ui.badge>
                            </td>
                            <td class="table-td hidden whitespace-nowrap tabular-nums sm:table-cell">{{ substr($schedule->shift->start_time, 0, 5) }}–{{ substr($schedule->shift->end_time, 0, 5) }}</td>
                            <td class="table-td whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    @can('schedule.update', $schedule)
                                        <x-ui.icon-action icon="edit" label="Ubah jadwal {{ $schedule->user->name }} {{ $schedule->work_date->format('d/m/Y') }}"
                                                          data-modal-open="jadwal-modal"
                                                          data-url="{{ route('schedules.update', $schedule) }}"
                                                          data-method="PUT"
                                                          data-title="Ubah Jadwal"
                                                          data-fields="{{ json_encode([
                                                              'user_id' => (string) $schedule->user_id,
                                                              'shift_id' => (string) $schedule->shift_id,
                                                              'branch_id' => (string) $schedule->branch_id,
                                                              'work_date' => $schedule->work_date->format('Y-m-d'),
                                                          ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}" />
                                    @endcan
                                    @can('schedule.delete', $schedule)
                                        <x-ui.icon-action icon="trash" tone="danger" label="Hapus jadwal {{ $schedule->user->name }} {{ $schedule->work_date->format('d/m/Y') }}"
                                                          data-modal-open="hapus-modal"
                                                          data-hapus="{{ route('schedules.destroy', $schedule) }}"
                                                          data-name="{{ $schedule->user->name }} · {{ $schedule->work_date->format('d/m/Y') }}" />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$schedules" />
            @endif
        </x-ui.card>
    </section>

    @php
        // Modal hapus hanya dirender bila aktor memang boleh menghapus salah satu baris.
        $adaHapus = $schedules->contains(fn ($baris) => auth()->user()->can('schedule.delete', $baris));
    @endphp

    @can('create', App\Models\ShiftSchedule::class)
        <x-ui.form-modal id="jadwal-modal" title="Tambah Jadwal" description="Satu staf satu shift per tanggal; bentrok ditolak sistem."
                         :action="route('schedules.store')" :auto-open="$errors->any()">
            @include('schedules._fields', ['schedule' => new App\Models\ShiftSchedule])
        </x-ui.form-modal>
    @endcan

    @if ($adaHapus)
        <x-ui.delete-modal id="hapus-modal" title="Hapus jadwal ini?" description="Jadwal yang dihapus tidak dapat dikembalikan." />
    @endif
@endsection
