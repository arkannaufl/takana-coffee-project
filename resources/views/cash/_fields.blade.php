{{-- Isian transaksi kas dipakai halaman penuh (cash/form) dan modal daftar/detail. --}}
<x-ui.form-input id="date" name="date" label="Tanggal" type="date" :required="true"
                 :value="old('date', $transaction->date?->format('Y-m-d') ?? now()->toDateString())" />

<x-ui.select id="type" name="type" label="Jenis" :required="true"
             :options="['masuk' => 'Kas Masuk', 'keluar' => 'Kas Keluar']"
             :selected="old('type', $transaction->type?->value)" placeholder="Pilih jenis" />

<x-ui.select id="cash_account_id" name="cash_account_id" label="Akun kas" :required="true"
             :options="$accounts->pluck('name', 'id')->all()"
             :selected="old('cash_account_id', $transaction->cash_account_id)" placeholder="Pilih akun" />

<div>
    <x-ui.select id="expense_category_id" name="expense_category_id" label="Kategori pengeluaran"
                 :options="$categories->mapWithKeys(fn ($category) => [$category->id => $category->code.' — '.$category->name])->all()"
                 :selected="old('expense_category_id', $transaction->expense_category_id)" placeholder="Tanpa kategori (kas masuk)" />
    <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Wajib untuk kas keluar, tidak boleh untuk kas masuk.</p>
</div>

<x-ui.form-input id="amount" name="amount" label="Nominal" type="number" step="0.01" :required="true"
                 :value="old('amount', $transaction->amount)" placeholder="0" />
<x-ui.form-input id="note" name="note" label="Catatan" :value="old('note', $transaction->note)" placeholder="Opsional" />
