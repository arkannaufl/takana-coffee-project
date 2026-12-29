{{-- Isi form cabang, dipakai halaman penuh maupun modal. --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-ui.form-input id="name" name="name" label="Nama" :value="old('name', $branch->name)" :required="true" />
    </div>
    <div class="sm:col-span-2">
        <x-ui.form-input id="address" name="address" label="Alamat" :value="old('address', $branch->address)" />
    </div>
    <x-ui.form-input id="latitude" name="latitude" label="Latitude" type="number" step="0.000001" :value="old('latitude', $branch->latitude)" :required="true" />
    <x-ui.form-input id="longitude" name="longitude" label="Longitude" type="number" step="0.000001" :value="old('longitude', $branch->longitude)" :required="true" />
    <x-ui.form-input id="radius_m" name="radius_m" label="Radius (meter)" type="number" :value="old('radius_m', $branch->radius_m ?? setting('attendance_radius_default', 150))" :required="true" />
    <div class="flex items-end">
        <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $branch->is_active ?? true)" />
    </div>
</div>
