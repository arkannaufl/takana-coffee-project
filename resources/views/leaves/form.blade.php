@extends('layouts.app')

@section('title', 'Ajukan Cuti & Izin | Takana Coffee')

@section('content')
    <section class="max-w-2xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Ajukan Cuti & Izin</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Form satu kolom. Pengajuan akan masuk antrean persetujuan manager operasional.</p>
        </div>

        <x-ui.card>
            <form method="POST" action="{{ route('leaves.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
                @csrf

                @include('leaves._fields')

                <div class="flex flex-col gap-3 sm:flex-row">
                    <x-ui.btn>Kirim pengajuan</x-ui.btn>
                    <x-ui.btn :href="route('leaves.index')" variant="secondary">Batal</x-ui.btn>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
