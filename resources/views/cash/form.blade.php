@extends('layouts.app')

@section('title', ($transaction->exists ? 'Ubah' : 'Catat') . ' Transaksi Kas | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $transaction->exists ? 'Ubah' : 'Catat' }} Transaksi Kas</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Transaksi manual tersimpan final. Kas keluar wajib punya kategori pengeluaran.</p>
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
            <form method="POST" action="{{ $transaction->exists ? route('cash.transactions.update', $transaction) : route('cash.transactions.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($transaction->exists)
                    @method('PUT')
                @endif

                <x-ui.form-input id="date" name="date" label="Tanggal" type="date" :required="true"
                                 :value="old('date', $transaction->date?->format('Y-m-d') ?? now()->toDateString())" />

                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Jenis <span class="text-red-600 dark:text-red-400">*</span></span>
                    <select id="type" name="type" required
                            class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="masuk" @selected(old('type', $transaction->type?->value) === 'masuk')>Kas Masuk</option>
                        <option value="keluar" @selected(old('type', $transaction->type?->value) === 'keluar')>Kas Keluar</option>
                    </select>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Akun kas <span class="text-red-600 dark:text-red-400">*</span></span>
                    <select id="cash_account_id" name="cash_account_id" required
                            class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Pilih akun</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected((int) old('cash_account_id', $transaction->cash_account_id) === $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Kategori pengeluaran</span>
                    <select id="expense_category_id" name="expense_category_id"
                            class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Tanpa kategori (kas masuk)</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('expense_category_id', $transaction->expense_category_id) === $category->id)>{{ $category->code }} — {{ $category->name }}</option>
                        @endforeach
                    </select>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Wajib untuk kas keluar, tidak boleh untuk kas masuk.</span>
                </label>

                <x-ui.form-input id="amount" name="amount" label="Nominal" type="number" step="0.01" :required="true"
                                 :value="old('amount', $transaction->amount)" placeholder="0" />
                <x-ui.form-input id="note" name="note" label="Catatan" :value="old('note', $transaction->note)" placeholder="Opsional" />

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                        Simpan
                    </button>
                    <a href="{{ route('manager.cash.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">
                        Batal
                    </a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
