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

<div @class([
    "rounded-2xl border border-dashed border-coffee-300 bg-coffee-50 p-4 dark:border-gray-700 dark:bg-gray-900",
    "border-red-400 dark:border-red-500" => $errors->has("proof"),
])>
    <div class="flex items-start gap-3">
        <span class="mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-gray-500 dark:bg-gray-800 dark:text-gray-400">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 16.5V6.75m0 0L8.25 10.5M12 6.75l3.75 3.75M4.5 16.5v1.5a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">Lampiran bukti <span class="font-normal text-gray-600 dark:text-gray-400">(opsional)</span></p>
            <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">Mis. surat dokter atau surat keterangan. JPG, JPEG, PNG, atau WEBP; maksimal 8 MB.</p>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <input id="proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp" class="peer sr-only" />
                <label for="proof" class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-brand-500 px-3.5 py-2 text-xs font-medium text-white transition hover:bg-brand-600 peer-focus-visible:ring-3 peer-focus-visible:ring-brand-500/30 dark:bg-brand-500 dark:hover:bg-brand-600">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3 16.5V18a2.25 2.25 0 0 0 2.25 2.25h13.5A2.25 2.25 0 0 0 21 18v-1.5M12 15V3m0 0L7.5 7.5M12 3l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    Pilih file
                </label>
                <span class="min-w-0 flex-1 truncate text-xs text-gray-600 dark:text-gray-400" data-file-name="proof">Belum ada file dipilih</span>
            </div>
        </div>
    </div>
    @error("proof")<p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
</div>

<p class="inline-flex items-center gap-2 rounded-xl bg-coffee-200 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
    Sisa kuota tahun berjalan: {{ $balance->remainingDays() }} dari {{ $balance->quota_days }} hari
</p>
