@extends('layouts.app')

@section('title', ($shift->exists ? 'Ubah' : 'Tambah') . ' Shift | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Jadwal Shift', 'url' => route('shifts.index')],
        ['label' => $shift->exists ? 'Ubah' : 'Tambah'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">
            {{ $shift->exists ? 'Ubah' : 'Tambah' }} Shift
        </h3>

        <form method="POST" action="{{ $shift->exists ? route('shifts.update', $shift) : route('shifts.store') }}" class="space-y-6">
            @csrf
            @if ($shift->exists)
                @method('PUT')
            @endif

            <x-ui.form-input id="name" name="name" label="Nama Shift" value="{{ old('name', $shift->name) }}" required />
            <x-ui.form-input id="start_time" name="start_time" label="Jam Mulai" type="time" value="{{ old('start_time', $shift->start_time ? substr($shift->start_time, 0, 5) : '') }}" required />
            <x-ui.form-input id="end_time" name="end_time" label="Jam Selesai" type="time" value="{{ old('end_time', $shift->end_time ? substr($shift->end_time, 0, 5) : '') }}" required />
            <x-ui.select id="crosses_midnight" name="crosses_midnight" label="Lewat Tengah Malam" :options="['0' => 'Tidak', '1' => 'Ya']" :selected="old('crosses_midnight', $shift->crosses_midnight)" />

            <div class="flex items-center gap-4">
                <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">
                    Simpan
                </button>
                <a href="{{ route('shifts.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
            </div>
        </form>
    </div>
@endsection
