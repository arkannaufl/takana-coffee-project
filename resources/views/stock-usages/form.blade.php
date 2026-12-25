@extends('layouts.app')

@section('title', 'Catat Pemakaian Stok | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Pengajuan pemakaian</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Stok berkurang saat pemakaian disimpan. Jumlah melebihi stok akan ditolak.</p>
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
            <form method="POST" action="{{ route('staff.stock-usage.store') }}" class="flex flex-col gap-5">
                @csrf

                @include('stock-usages._fields')

                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.btn>Simpan</x-ui.btn>
                    <x-ui.btn :href="route('staff.stock-usage.index')" variant="secondary">Batal</x-ui.btn>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
