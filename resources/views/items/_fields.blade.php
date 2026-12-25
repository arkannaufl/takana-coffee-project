{{-- Isi form barang, dipakai halaman penuh maupun modal. --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-ui.form-input id="name" name="name" label="Nama barang" :value="old('name', $item->name)" :required="true" />
    </div>
    <x-ui.select id="unit" name="unit" label="Satuan"
                 :options="collect($units)->mapWithKeys(fn ($unit) => [$unit->value => $unit->label()])->all()"
                 :selected="old('unit', $item->unit?->value)" :required="true" placeholder="Pilih satuan" />
    <x-ui.form-input id="min_stock" name="min_stock" label="Stok minimal" type="number" step="0.001" :value="old('min_stock', $item->min_stock ?? 0)" :required="true" />
    <x-ui.form-input id="package_qty" name="package_qty" label="Qty per kemasan" type="number" step="0.001" :value="old('package_qty', $item->package_qty)" :required="true" />
    <x-ui.form-input id="package_price" name="package_price" label="Harga per kemasan" type="number" step="0.01" :value="old('package_price', $item->package_price)" :required="true" />
    <div class="flex items-end sm:col-span-2">
        <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $item->is_active ?? true)" />
    </div>
</div>
