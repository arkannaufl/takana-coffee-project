@extends('layouts.app')

@section('title', ($account->exists ? 'Ubah' : 'Tambah') . ' Akun Kas | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $account->exists ? 'Ubah' : 'Tambah' }} Akun Kas</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Saldo awal menjadi titik mulai perhitungan saldo berjalan akun ini.</p>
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
            <form method="POST" action="{{ $account->exists ? route('cash.accounts.update', $account) : route('cash.accounts.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($account->exists)
                    @method('PUT')
                @endif

                <x-ui.form-input id="name" name="name" label="Nama akun" :value="old('name', $account->name)" :required="true" />

                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Jenis <span class="text-red-600 dark:text-red-400">*</span></span>
                    <select id="type" name="type" required
                            class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="bank" @selected(old('type', $account->type) === 'bank')>Bank</option>
                        <option value="cash" @selected(old('type', $account->type) === 'cash')>Tunai</option>
                    </select>
                </label>

                <x-ui.form-input id="opening_balance" name="opening_balance" label="Saldo awal" type="number" step="0.01" :required="true"
                                 :value="old('opening_balance', $account->opening_balance ?? 0)" />
                <x-ui.form-input id="opening_date" name="opening_date" label="Tanggal saldo awal" type="date" :required="true"
                                 :value="old('opening_date', $account->opening_date?->format('Y-m-d') ?? now()->toDateString())" />

                <label class="flex min-h-11 items-center gap-3">
                    <input id="is_active" name="is_active" type="checkbox" value="1"
                           @checked(old('is_active', $account->exists ? $account->is_active : true))
                           class="size-5 rounded border-coffee-200 text-brand-600 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Akun aktif</span>
                </label>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                        Simpan
                    </button>
                    <a href="{{ route('cash.accounts.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">
                        Batal
                    </a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
