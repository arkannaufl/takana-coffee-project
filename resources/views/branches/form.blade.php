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

                @include('branches._fields')

                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.btn>Simpan</x-ui.btn>
                    <x-ui.btn :href="route('branches.index')" variant="secondary">Batal</x-ui.btn>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
