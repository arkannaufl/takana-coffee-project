{{-- Isian akun kas dipakai halaman penuh (cash/accounts/form) dan modal daftar akun. --}}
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
    <x-ui.checkbox id="is_active" name="is_active" :checked="old('is_active', $account->exists ? $account->is_active : true)" />
    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Akun aktif</span>
</label>
