@extends('layouts.app')

@section('title', 'Detail Dokumen | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'SOP & Resep', 'url' => route('sop.index')],
        ['label' => $document->title],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        @if (session('status'))
            <p class="mb-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $document->title }}</h3>
                    <span class="rounded-full bg-brand-100 px-2 py-0.5 text-xs font-medium text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">{{ $document->category->label() }}</span>
                    @if ($document->is_active)
                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700 dark:bg-green-500/10 dark:text-green-400">Aktif</span>
                    @else
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">Nonaktif</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Diunggah oleh {{ $document->uploadedBy?->name ?? '-' }} &middot; {{ $document->created_at?->format('Y-m-d H:i') ?? '-' }}
                </p>
            </div>
        </div>

        @if ($document->body)
            <div class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-sm leading-relaxed text-gray-800 dark:text-gray-200">{!! nl2br(e($document->body)) !!}</p>
            </div>
        @endif

        @if ($document->pdf_path)
            <div class="mt-4">
                <a href="{{ route('sop.pdf', $document) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                    Unduh PDF
                </a>
            </div>
        @endif

        <div class="mt-5 flex flex-wrap items-center gap-2">
            <a href="{{ route('sop.index') }}" class="rounded-lg bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80">Kembali</a>

            @can('sop.update', $document)
                <a href="{{ route('sop.edit', $document) }}" class="rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Ubah</a>
            @endcan

            @can('sop.delete', $document)
                <form method="POST" action="{{ route('sop.destroy', $document) }}" onsubmit="return confirm('Nonaktifkan dokumen ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg bg-red-500 px-4 py-2 text-sm font-medium text-white hover:bg-red-600">Nonaktifkan</button>
                </form>
            @endcan
        </div>
    </div>
@endsection
