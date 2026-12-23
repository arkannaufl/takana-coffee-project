@extends('layouts.app')

@section('title', ($document->exists ? 'Ubah' : 'Tambah') . ' Dokumen | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'SOP & Resep', 'url' => route('sop.index')],
        ['label' => $document->exists ? 'Ubah' : 'Tambah'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">
            {{ $document->exists ? 'Ubah Dokumen' : 'Tambah Dokumen' }}
        </h3>

        <form method="POST"
              action="{{ $document->exists ? route('sop.update', $document) : route('sop.store') }}"
              enctype="multipart/form-data"
              class="space-y-6">
            @csrf
            @if ($document->exists)
                @method('PUT')
            @endif

            <x-ui.form-input id="title" name="title" label="Judul" value="{{ old('title', $document->title) }}" required />
            @error('title')
                <p class="text-sm text-red-500">{{ $message }}</p>
            @enderror

            <div>
                <label for="category" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Kategori <span class="text-red-500">*</span>
                </label>
                <select id="category" name="category" required
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected(old('category', $document->category?->value) === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
                @error('category')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="body" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Isi Teks</label>
                <textarea id="body" name="body" rows="10"
                          placeholder="Tulis langkah atau bahan di sini. Kosongkan bila hanya mengunggah PDF."
                          class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs outline-none placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ old('body', $document->body) }}</textarea>
                @error('body')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="pdf" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Berkas PDF</label>
                <input id="pdf" name="pdf" type="file" accept="application/pdf"
                       class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">PDF; maksimal 10 MB. Kosongkan bila hanya isi teks.</p>
                @if ($document->pdf_path)
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        Berkas tersimpan: <a href="{{ route('sop.pdf', $document) }}" class="text-brand-600 hover:underline">unduh PDF lama</a>. Unggah berkas baru untuk menggantinya.
                    </p>
                @endif
                @error('pdf')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-2">
                <input id="is_active" name="is_active" type="checkbox" value="1"
                       @checked(old('is_active', $document->is_active ?? true))
                       class="size-4 rounded border-gray-300 text-brand-300">
                <label for="is_active" class="text-sm font-medium text-gray-700 dark:text-gray-400">Aktif</label>
            </div>

            <div class="flex items-center gap-4">
                <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">
                    Simpan
                </button>
                <a href="{{ $document->exists ? route('sop.show', $document) : route('sop.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
            </div>
        </form>
    </div>
@endsection
