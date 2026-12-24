{{-- Isi form jadwal, dipakai halaman penuh maupun modal. --}}
<x-ui.select id="user_id" name="user_id" label="Staf/Manager" :options="$users->pluck('name', 'id')->all()"
             :selected="old('user_id', $schedule->user_id)" :required="true" placeholder="Pilih orang" />
<x-ui.select id="shift_id" name="shift_id" label="Shift" :options="$shifts->pluck('name', 'id')->all()"
             :selected="old('shift_id', $schedule->shift_id)" :required="true" placeholder="Pilih shift" />
<x-ui.select id="branch_id" name="branch_id" label="Cabang (wajib untuk staf)" :options="$branches->pluck('name', 'id')->all()"
             :selected="old('branch_id', $schedule->branch_id)" placeholder="Tanpa cabang (jadwal manager)" />
<x-ui.form-input id="work_date" name="work_date" label="Tanggal" type="date" :required="true"
                 :value="old('work_date', $schedule->work_date?->format('Y-m-d'))" />
