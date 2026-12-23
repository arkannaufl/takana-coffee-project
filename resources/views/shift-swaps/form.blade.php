@extends('layouts.app')

@section('title', 'Ajukan Tukar Shift | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Ajukan Tukar Shift</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Pilih jadwal Anda dan jadwal rekan yang ingin ditukar. Persetujuan manager tetap wajib.</p>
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
            <form method="POST" action="{{ route('shift-swaps.store') }}" class="flex flex-col gap-5">
                @csrf

                <x-ui.select id="requester_schedule_id" name="requester_schedule_id" label="Jadwal saya" :options="$schedules->mapWithKeys(fn ($schedule) => [$schedule->id => $schedule->work_date->format('Y-m-d').' - '.$schedule->shift->name])->all()"
                             :selected="old('requester_schedule_id')" :required="true" placeholder="Pilih jadwal" />
                <x-ui.select id="target_schedule_id" name="target_schedule_id" label="Jadwal rekan" :options="$targets->mapWithKeys(fn ($schedule) => [$schedule->id => $schedule->user->name.' - '.$schedule->work_date->format('Y-m-d').' - '.$schedule->shift->name])->all()"
                             :selected="old('target_schedule_id')" :required="true" placeholder="Pilih jadwal rekan" />
                <x-ui.form-input id="note" name="note" label="Catatan" :value="old('note')" placeholder="Alasan tukar shift" />

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Kirim</button>
                    <a href="{{ route('shift-swaps.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">Batal</a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
