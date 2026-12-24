@extends('layouts.app')

@section('title', ($branch->exists ? 'Ubah' : 'Tambah') . ' Cabang | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $branch->exists ? 'Ubah' : 'Tambah' }} Cabang</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Koordinat dan radius dipakai untuk memvalidasi lokasi presensi staf.</p>
        </div>

        @include('partials.flash')

        <x-ui.card>
            <form method="POST" action="{{ $branch->exists ? route('branches.update', $branch) : route('branches.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($branch->exists)
                    @method('PUT')
                @endif

                <x-ui.form-input id="name" name="name" label="Nama" :value="old('name', $branch->name)" :required="true" />
                <x-ui.form-input id="address" name="address" label="Alamat" :value="old('address', $branch->address)" />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-ui.form-input id="latitude" name="latitude" label="Latitude" type="number" step="0.000001" :value="old('latitude', $branch->latitude)" :required="true" />
                    <x-ui.form-input id="longitude" name="longitude" label="Longitude" type="number" step="0.000001" :value="old('longitude', $branch->longitude)" :required="true" />
                </div>

                <x-ui.form-input id="radius_m" name="radius_m" label="Radius (meter)" type="number" :value="old('radius_m', $branch->radius_m)" :required="true" />
                <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $branch->is_active ?? true)" />

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Simpan</button>
                    <a href="{{ route('branches.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">Batal</a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
