@extends('layouts.app')

@section('title', ($transaction->exists ? 'Ubah' : 'Catat') . ' Transaksi Kas | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Transaksi Kas', 'url' => route('manager.cash.index')],
        ['label' => $transaction->exists ? 'Ubah' : 'Catat'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">
            {{ $transaction->exists ? 'Ubah' : 'Catat' }} Transaksi Kas
        </h3>

        <form method="POST" action="{{ $transaction->exists ? route('cash.transactions.update', $transaction) : route('cash.transactions.store') }}" class="space-y-6">
            @csrf
            @if ($transaction->exists)
                @method('PUT')
            @endif

            <x-ui.form-input id="date" name="date" label="Tanggal" type="date" value="{{ old('date', $transaction->date?->format('Y-m-d') ?? now()->toDateString()) }}" required />

            <div>
                <label for="type" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jenis <span class="text-red-500">*</span></label>
                <select id="type" name="type" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <option value="masuk" @selected(old('type', $transaction->type?->value) === 'masuk')>Kas Masuk</option>
                    <option value="keluar" @selected(old('type', $transaction->type?->value) === 'keluar')>Kas Keluar</option>
                </select>
                @error('type')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="cash_account_id" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Akun Kas <span class="text-red-500">*</span></label>
                <select id="cash_account_id" name="cash_account_id" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <option value="">Pilih akun</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((int) old('cash_account_id', $transaction->cash_account_id) === $account->id)>{{ $account->name }}</option>
                    @endforeach
                </select>
                @error('cash_account_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="expense_category_id" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Kategori Pengeluaran</label>
                <select id="expense_category_id" name="expense_category_id" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <option value="">Tanpa kategori (kas masuk)</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('expense_category_id', $transaction->expense_category_id) === $category->id)>{{ $category->code }} — {{ $category->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Wajib untuk kas keluar, tidak boleh untuk kas masuk.</p>
                @error('expense_category_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-ui.form-input id="amount" name="amount" label="Nominal" type="number" step="0.01" value="{{ old('amount', $transaction->amount) }}" required />
            <x-ui.form-input id="note" name="note" label="Catatan" value="{{ old('note', $transaction->note) }}" />

            <div class="flex items-center gap-4">
                <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Simpan</button>
                <a href="{{ route('manager.cash.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
            </div>
        </form>
    </div>
@endsection
