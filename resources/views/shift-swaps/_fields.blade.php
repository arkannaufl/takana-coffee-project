{{-- Isian tukar shift dipakai halaman penuh (shift-swaps/form) dan modal daftar pengajuan. --}}
<x-ui.select id="requester_schedule_id" name="requester_schedule_id" label="Jadwal saya" :options="$schedules->mapWithKeys(fn ($schedule) => [$schedule->id => $schedule->work_date->format('Y-m-d').' - '.$schedule->shift->name])->all()"
             :selected="old('requester_schedule_id')" :required="true" placeholder="Pilih jadwal" />
<x-ui.select id="target_schedule_id" name="target_schedule_id" label="Jadwal rekan" :options="$targets->mapWithKeys(fn ($schedule) => [$schedule->id => $schedule->user->name.' - '.$schedule->work_date->format('Y-m-d').' - '.$schedule->shift->name])->all()"
             :selected="old('target_schedule_id')" :required="true" placeholder="Pilih jadwal rekan" />
<x-ui.form-input id="note" name="note" label="Catatan" :value="old('note')" placeholder="Alasan tukar shift" />
