@extends('layouts.app')

@section('title', ($shift->exists ? 'Ubah' : 'Tambah') . ' Shift | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $shift->exists ? 'Ubah' : 'Tambah' }} Shift</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Tandai lewat tengah malam bila jam selesai lebih kecil dari jam mulai.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-ui.card>
            <form method="POST" action="{{ $shift->exists ? route('shifts.update', $shift) : route('shifts.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($shift->exists)
                    @method('PUT')
                @endif

                <x-ui.form-input id="name" name="name" label="Nama shift" :value="old('name', $shift->name)" :required="true" />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-ui.form-input id="start_time" name="start_time" label="Jam mulai" type="time" :required="true"
                                     :value="old('start_time', $shift->start_time ? substr($shift->start_time, 0, 5) : '')" />
                    <x-ui.form-input id="end_time" name="end_time" label="Jam selesai" type="time" :required="true"
                                     :value="old('end_time', $shift->end_time ? substr($shift->end_time, 0, 5) : '')" />
                </div>

                <x-ui.select id="crosses_midnight" name="crosses_midnight" label="Lewat tengah malam"
                             :options="['0' => 'Tidak', '1' => 'Ya']" :selected="old('crosses_midnight', $shift->crosses_midnight)" />

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Simpan</button>
                    <a href="{{ route('shifts.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">Batal</a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
