@extends('layouts.app')

@section('title', ($document->exists ? 'Ubah' : 'Tambah') . ' Dokumen | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $document->exists ? 'Ubah' : 'Tambah' }} Dokumen</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Isi teks atau unggah PDF; keduanya boleh berdiri sendiri. Maksimal satu PDF 10 MB.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-ui.card>
            <form method="POST"
                  action="{{ $document->exists ? route('sop.update', $document) : route('sop.store') }}"
                  enctype="multipart/form-data"
                  class="flex flex-col gap-5">
                @csrf
                @if ($document->exists)
                    @method('PUT')
                @endif

                <x-ui.form-input id="title" name="title" label="Judul" :value="old('title', $document->title)" :required="true" />

                <x-ui.select id="category" name="category" label="Kategori"
                             :options="collect($categories)->mapWithKeys(fn ($category) => [$category->value => $category->label()])->all()"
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
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">PDF; maksimal 10 MB. Kosongkan bila hanya isi teks.</p>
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
                    <input id="is_active" name="is_active" type="checkbox" value="1"
                           @checked(old('is_active', $document->is_active ?? true))
                           class="size-4 rounded border-coffee-300 text-brand-500 dark:border-gray-700">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Aktif</span>
                </label>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Simpan</button>
                    <a href="{{ $document->exists ? route('sop.show', $document) : route('sop.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">Batal</a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
