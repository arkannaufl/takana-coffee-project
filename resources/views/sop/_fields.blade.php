{{-- Isian dokumen SOP dipakai halaman penuh (sop/form) dan modal tambah/ubah. --}}
<x-ui.form-input id="title" name="title" label="Judul" :value="old('title', $document->title)" :required="true" />

<x-ui.select id="category" name="category" label="Kategori"
             :options="collect(\App\Enums\SopCategory::cases())->mapWithKeys(fn ($category) => [$category->value => $category->label()])->all()"
             :selected="old('category', $document->category?->value)" :required="true" placeholder="Pilih kategori" />

<div>
    <label for="body" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Isi teks</label>
    <textarea id="body" name="body" rows="10"
              placeholder="Tulis langkah atau bahan di sini. Kosongkan bila hanya mengunggah PDF."
              class="w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 py-2.5 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ old('body', $document->body) }}</textarea>
    @error('body')
        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="pdf" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Berkas PDF</label>
    <input id="pdf" name="pdf" type="file" accept="application/pdf"
           class="w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 py-2.5 text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-brand-500 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-white dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">PDF; maksimal 10 MB. Kosongkan bila hanya isi teks.</p>
    @if ($document->pdf_path)
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
            Berkas tersimpan: <a href="{{ route('sop.pdf', $document) }}" class="font-medium text-brand-700 hover:underline dark:text-brand-300">unduh PDF lama</a>. Unggah berkas baru untuk menggantinya.
        </p>
    @endif
    @error('pdf')
        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>

<label class="flex items-center gap-3">
    <x-ui.checkbox id="is_active" name="is_active" :checked="old('is_active', $document->is_active ?? true)" />
    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Aktif</span>
</label>
