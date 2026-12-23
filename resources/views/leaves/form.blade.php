@extends('layouts.app')

@section('title', 'Ajukan Cuti & Izin | Takana Coffee')

@section('content')
    <section class="max-w-2xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Ajukan Cuti & Izin</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Form satu kolom. Pengajuan akan masuk antrean persetujuan manager operasional.</p>
            <p class="mt-4 inline-flex items-center gap-2 rounded-xl bg-coffee-200 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                Saldo tahun berjalan: {{ $balance->remainingDays() }} dari {{ $balance->quota_days }} hari
            </p>
        </div>

        <x-ui.card>
            <form method="POST" action="{{ route('leaves.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
                @csrf

                <x-ui.select id="type" name="type" label="Jenis pengajuan" :required="true"
                             :options="['cuti' => 'Cuti', 'izin' => 'Izin', 'sakit' => 'Sakit']"
                             :selected="old('type')" />

                <x-ui.form-input id="start_date" name="start_date" type="date" label="Tanggal mulai" :value="old('start_date')" :required="true" />
                <x-ui.form-input id="end_date" name="end_date" type="date" label="Tanggal selesai" :value="old('end_date')" :required="true" />

                <div>
                    <label for="reason" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Alasan <span class="text-red-500">*</span></label>
                    <textarea id="reason" name="reason" rows="4" required
                              class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-3 text-sm text-gray-800 shadow-theme-xs outline-none focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ old('reason') }}</textarea>
                    @error('reason')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>

                <div data-dropzone="doctor-letter" class="rounded-2xl border border-dashed border-coffee-300 bg-coffee-50 p-5 text-center dark:border-gray-700 dark:bg-gray-900">
                    <svg class="mx-auto size-8 text-gray-400" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 16.5V6.75m0 0L8.25 10.5M12 6.75l3.75 3.75M4.5 16.5v1.5a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <label for="doctor_letter" class="mt-3 block text-sm font-medium text-gray-700 dark:text-gray-300">Surat dokter (opsional untuk sakit)</label>
                    <input id="doctor_letter" name="doctor_letter" type="file" accept="image/jpeg,image/png,image/webp"
                           class="mt-3 block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-500 file:px-4 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-brand-600 dark:text-gray-300" />
                    <p class="mt-2 text-xs font-medium text-gray-700 dark:text-gray-300" data-file-name="doctor_letter">Belum ada file dipilih</p>
                    <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">JPG, JPEG, PNG, atau WEBP; maksimal 8 MB.</p>
                    @error('doctor_letter')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-col gap-3 sm:flex-row">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                        Kirim pengajuan
                    </button>
                    <a href="{{ route('leaves.index') }}" class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 transition-colors hover:bg-coffee-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                        Batal
                    </a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
