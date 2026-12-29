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
        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>

<x-ui.file-upload name="pdf" label="Berkas PDF" accept="application/pdf"
    description="PDF; maksimal 10 MB. Kosongkan bila hanya isi teks."
    :existing-url="$document->pdf_path ? route('sop.pdf', $document) : null"
    existing-label="PDF tersimpan" />

<label class="flex items-center gap-3">
    <x-ui.checkbox id="is_active" name="is_active" :checked="old('is_active', $document->is_active ?? true)" />
    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Aktif</span>
</label>
