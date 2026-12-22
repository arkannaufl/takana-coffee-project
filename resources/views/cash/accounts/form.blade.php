@extends('layouts.app')

@section('title', ($account->exists ? 'Ubah' : 'Tambah') . ' Akun Kas | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Akun Kas', 'url' => route('cash.accounts.index')],
        ['label' => $account->exists ? 'Ubah' : 'Tambah'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">
            {{ $account->exists ? 'Ubah' : 'Tambah' }} Akun Kas
        </h3>

        <form method="POST" action="{{ $account->exists ? route('cash.accounts.update', $account) : route('cash.accounts.store') }}" class="space-y-6">
            @csrf
            @if ($account->exists)
                @method('PUT')
            @endif

            <x-ui.form-input id="name" name="name" label="Nama Akun" value="{{ old('name', $account->name) }}" required />

            <div>
                <label for="type" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jenis <span class="text-red-500">*</span></label>
                <select id="type" name="type" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <option value="bank" @selected(old('type', $account->type) === 'bank')>Bank</option>
                    <option value="cash" @selected(old('type', $account->type) === 'cash')>Tunai</option>
                </select>
                @error('type')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-ui.form-input id="opening_balance" name="opening_balance" label="Saldo Awal" type="number" step="0.01" value="{{ old('opening_balance', $account->opening_balance ?? 0) }}" required />
            <x-ui.form-input id="opening_date" name="opening_date" label="Tanggal Saldo Awal" type="date" value="{{ old('opening_date', $account->opening_date?->format('Y-m-d') ?? now()->toDateString()) }}" required />
            <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $account->exists ? $account->is_active : true)" />

            <div class="flex items-center gap-4">
                <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">
                    Simpan
                </button>
                <a href="{{ route('cash.accounts.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
            </div>
        </form>
    </div>
@endsection
