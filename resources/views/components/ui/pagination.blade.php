@props([
    'paginator',
    'window' => 2,
])

@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();

    $pages = collect(range(
        max(1, $current - $window),
        min($last, $current + $window),
    ));

    $navBase = 'flex size-9 items-center justify-center rounded-lg border border-coffee-200 text-gray-600 transition-colors hover:bg-coffee-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800';
@endphp

@if ($last > 1)
    <nav {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-between gap-3']) }}
         aria-label="Navigasi halaman">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="{{ $navBase }} opacity-40" aria-disabled="true" aria-label="Halaman sebelumnya">
                    <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M12.5 4.167 6.667 10l5.833 5.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="{{ $navBase }}" rel="prev" aria-label="Halaman sebelumnya">
                    <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M12.5 4.167 6.667 10l5.833 5.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
            @endif

            @foreach ($pages as $page)
                @if ($page === $current)
                    <span class="flex size-9 items-center justify-center rounded-lg bg-brand-500 text-sm font-medium text-white dark:bg-brand-300 dark:text-brand-950"
                          aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}"
                       class="flex size-9 items-center justify-center rounded-lg text-sm font-medium text-gray-600 transition-colors hover:bg-coffee-50 dark:text-gray-300 dark:hover:bg-gray-800"
                       aria-label="Halaman {{ $page }}">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="{{ $navBase }}" rel="next" aria-label="Halaman berikutnya">
                    <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M7.5 4.167 13.333 10 7.5 15.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
            @else
                <span class="{{ $navBase }} opacity-40" aria-disabled="true" aria-label="Halaman berikutnya">
                    <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M7.5 4.167 13.333 10 7.5 15.833" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
