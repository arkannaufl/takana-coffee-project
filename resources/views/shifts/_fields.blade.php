{{-- Isi form shift, dipakai halaman penuh maupun modal. --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-ui.form-input id="name" name="name" label="Nama shift" :value="old('name', $shift->name)" :required="true" />
    </div>
    <x-ui.form-input id="start_time" name="start_time" label="Jam mulai" type="time" :required="true"
                     :value="old('start_time', $shift->start_time ? substr($shift->start_time, 0, 5) : '')" />
    <x-ui.form-input id="end_time" name="end_time" label="Jam selesai" type="time" :required="true"
                     :value="old('end_time', $shift->end_time ? substr($shift->end_time, 0, 5) : '')" />
    <div class="sm:col-span-2">
        <x-ui.select id="crosses_midnight" name="crosses_midnight" label="Lewat tengah malam"
                     :options="['0' => 'Tidak', '1' => 'Ya']" :selected="old('crosses_midnight', $shift->crosses_midnight)" />
    </div>
</div>
