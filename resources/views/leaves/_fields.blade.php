{{-- Isian cuti/izin dipakai halaman penuh (leaves/form) dan modal daftar pengajuan. --}}
<x-ui.select id="type" name="type" label="Jenis pengajuan" :required="true"
             :options="['cuti' => 'Cuti', 'izin' => 'Izin']"
             :selected="old('type')" />

<x-ui.form-input id="start_date" name="start_date" type="date" label="Tanggal mulai" :value="old('start_date')" :required="true" />
<x-ui.form-input id="end_date" name="end_date" type="date" label="Tanggal selesai" :value="old('end_date')" :required="true" />

<div>
    <label for="reason" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Alasan <span class="text-red-500">*</span></label>
    <textarea id="reason" name="reason" rows="4" required
              class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-3 text-sm text-gray-800 shadow-theme-xs outline-none focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ old('reason') }}</textarea>
    @error('reason')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
</div>

<x-ui.file-upload name="proof" label="Lampiran bukti (opsional)"
    description="Mis. surat dokter atau surat keterangan. JPG, JPEG, PNG, atau WEBP; maksimal 8 MB."
    accept="image/jpeg,image/png,image/webp" />
<p class="inline-flex items-center gap-2 rounded-xl bg-coffee-200 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
    Sisa kuota tahun berjalan: {{ $balance->remainingDays() }} dari {{ $balance->quota_days }} hari
</p>
