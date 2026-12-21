@extends('layouts.app')

@section('title', ($schedule->exists ? 'Ubah' : 'Tambah') . ' Jadwal | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Jadwal Staf', 'url' => route('schedules.index')],
        ['label' => $schedule->exists ? 'Ubah' : 'Tambah'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6">
        <h3 class="mb-6 text-lg font-semibold">{{ $schedule->exists ? 'Ubah' : 'Tambah' }} Jadwal</h3>
        <form method="POST" action="{{ $schedule->exists ? route('schedules.update', $schedule) : route('schedules.store') }}" class="space-y-6">
            @csrf
            @if ($schedule->exists) @method('PUT') @endif
            <x-ui.select id="user_id" name="user_id" label="Staf/Manager" :options="$users->pluck('name', 'id')->all()" :selected="old('user_id', $schedule->user_id)" required />
            <x-ui.select id="shift_id" name="shift_id" label="Shift" :options="$shifts->pluck('name', 'id')->all()" :selected="old('shift_id', $schedule->shift_id)" required />
            @if (old('user_id', $schedule->user_id) && optional($users->firstWhere('id', old('user_id', $schedule->user_id)))->role === 'staf')
                <x-ui.select id="branch_id" name="branch_id" label="Cabang" :options="$branches->pluck('name', 'id')->all()" :selected="old('branch_id', $schedule->branch_id)" required />
            @else
                <input type="hidden" name="branch_id" value="">
            @endif
            <x-ui.form-input id="work_date" name="work_date" label="Tanggal" type="date" value="{{ old('work_date', $schedule->work_date?->format('Y-m-d')) }}" required />
            <div class="flex gap-4"><button type="submit" class="rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white">Simpan</button><a href="{{ route('schedules.index') }}" class="py-2 text-sm text-gray-600">Batal</a></div>
        </form>
    </div>
@endsection
