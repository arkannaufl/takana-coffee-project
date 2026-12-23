@extends('layouts.app')

@section('title', ($schedule->exists ? 'Ubah' : 'Tambah') . ' Jadwal | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $schedule->exists ? 'Ubah' : 'Tambah' }} Jadwal</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Staf wajib punya cabang; jadwal manager boleh tanpa cabang.</p>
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
            <form method="POST" action="{{ $schedule->exists ? route('schedules.update', $schedule) : route('schedules.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($schedule->exists)
                    @method('PUT')
                @endif

                <x-ui.select id="user_id" name="user_id" label="Staf/Manager" :options="$users->pluck('name', 'id')->all()"
                             :selected="old('user_id', $schedule->user_id)" :required="true" placeholder="Pilih orang" />
                <x-ui.select id="shift_id" name="shift_id" label="Shift" :options="$shifts->pluck('name', 'id')->all()"
                             :selected="old('shift_id', $schedule->shift_id)" :required="true" placeholder="Pilih shift" />
                <x-ui.select id="branch_id" name="branch_id" label="Cabang (wajib untuk staf)" :options="$branches->pluck('name', 'id')->all()"
                             :selected="old('branch_id', $schedule->branch_id)" placeholder="Tanpa cabang (jadwal manager)" />
                <x-ui.form-input id="work_date" name="work_date" label="Tanggal" type="date" :required="true"
                                 :value="old('work_date', $schedule->work_date?->format('Y-m-d'))" />

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Simpan</button>
                    <a href="{{ route('schedules.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">Batal</a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
