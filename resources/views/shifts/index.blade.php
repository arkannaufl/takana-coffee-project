@extends('layouts.app')

@section('title', 'Jadwal Shift | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Shift</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Shift dipakai sebagai pilihan jadwal staf dan acuan presensi.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.stat-inline :count="$shifts->total()" label="shift terdaftar" icon="calendar" />
            </div>
        </div>

        <x-ui.card :padded="false">
            <x-ui.table-toolbar :count="$shifts->total()" label="shift" :search="route('shifts.index')"
                                description="Jam kerja yang bisa dipakai saat menyusun jadwal shift.">
                @can('viewAny', App\Models\Shift::class)
                    <x-ui.export-excel :href="route('exports.download', ['subject' => 'shifts']).(request()->getQueryString() ? '?'.request()->getQueryString() : '')" variant="secondary" />
                @endcan
                @can('create', App\Models\Shift::class)
                    <x-ui.btn type="button" data-modal-open="shift-modal" data-url="{{ route('shifts.store') }}" data-title="Tambah Shift">Tambah Shift</x-ui.btn>
                @endcan
            </x-ui.table-toolbar>

            @if ($shifts->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="kalender" title="Belum ada shift." description="Tambahkan shift pagi, siang, atau malam terlebih dahulu." />
                </div>
            @else
                <x-ui.table :headers="['Nama', 'Jam mulai', 'Jam selesai', 'Lewat tengah malam', ['label' => 'Aksi', 'align' => 'right']]">
                    @foreach ($shifts as $shift)
                        <tr data-shift-row="{{ $shift->id }}">
                            <td class="table-td font-medium text-gray-800 dark:text-white/90">{{ $shift->name }}</td>
                            <td class="table-td whitespace-nowrap tabular-nums">{{ substr($shift->start_time, 0, 5) }}</td>
                            <td class="table-td whitespace-nowrap tabular-nums">{{ substr($shift->end_time, 0, 5) }}</td>
                            <td class="table-td whitespace-nowrap">
                                <x-ui.badge :tone="$shift->crosses_midnight ? 'amber' : 'gray'">{{ $shift->crosses_midnight ? 'Ya' : 'Tidak' }}</x-ui.badge>
                            </td>
                            <td class="table-td whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    @can('update', $shift)
                                        <x-ui.icon-action icon="edit" label="Ubah shift {{ $shift->name }}"
                                                          data-modal-open="shift-modal"
                                                          data-url="{{ route('shifts.update', $shift) }}"
                                                          data-method="PUT"
                                                          data-title="Ubah Shift"
                                                          data-fields="{{ json_encode([
                                                              'name' => $shift->name,
                                                              'start_time' => substr($shift->start_time, 0, 5),
                                                              'end_time' => substr($shift->end_time, 0, 5),
                                                              'crosses_midnight' => $shift->crosses_midnight ? '1' : '0',
                                                          ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}" />
                                    @endcan
                                    @can('delete', $shift)
                                        <x-ui.icon-action icon="trash" tone="danger" label="Hapus shift {{ $shift->name }}"
                                                          data-modal-open="hapus-modal"
                                                          data-hapus="{{ route('shifts.destroy', $shift) }}"
                                                          data-name="{{ $shift->name }}" />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$shifts" />
            @endif
        </x-ui.card>
    </section>

    @php
        // Modal hapus hanya dirender bila aktor memang boleh menghapus salah satu baris.
        $adaHapus = $shifts->contains(fn ($baris) => auth()->user()->can('delete', $baris));
    @endphp

    @can('create', App\Models\Shift::class)
        <x-ui.form-modal id="shift-modal" title="Tambah Shift" description="Tandai lewat tengah malam bila jam selesai lebih kecil dari jam mulai."
                         :action="route('shifts.store')" :auto-open="$errors->any()">
            @include('shifts._fields', ['shift' => new App\Models\Shift])
        </x-ui.form-modal>
    @endcan

    @if ($adaHapus)
        <x-ui.delete-modal id="hapus-modal" title="Hapus shift ini?" description="Shift yang dihapus tidak dapat dikembalikan." />
    @endif
@endsection
