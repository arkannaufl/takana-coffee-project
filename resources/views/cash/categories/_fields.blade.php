{{-- Isi form kategori pengeluaran, dipakai halaman penuh maupun modal. --}}
<x-ui.form-input id="code" name="code" label="Kode" :value="old('code', $category->code)" placeholder="1.3" :required="true" />
<x-ui.form-input id="name" name="name" label="Nama kategori" :value="old('name', $category->name)" :required="true" />

<label class="flex min-h-11 items-center gap-3">
    <input id="is_active" name="is_active" type="checkbox" value="1"
           @checked(old('is_active', $category->exists ? $category->is_active : true))
           class="size-5 rounded border-coffee-200 text-brand-600 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Kategori aktif</span>
</label>
