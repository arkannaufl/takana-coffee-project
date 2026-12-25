@props([
    'count' => null,
    'label' => 'data',
    'search' => null,
    'searchPlaceholder' => 'Cari data...',
    'action' => null,
    'description' => null,
])

{{-- Baris atas kartu tabel seperti demo: konteks + jumlah data di kiri, pencarian + aksi di kanan. --}}
<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 border-b border-coffee-200 p-5 dark:border-gray-800 sm:p-6 xl:flex-row xl:items-center xl:justify-between']) }}>
    <div class="min-w-0 flex-1">
        @if ($description)
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
        @endif
        @if ($count !== null)
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ number_format((float) $count, 0, ',', '.') }} {{ $label }}</p>
        @endif
    </div>

    <div class="grid gap-3 sm:flex sm:items-center xl:shrink-0 xl:justify-end">
        @if ($search !== null)
            <form method="GET" action="{{ $search }}" role="search" class="min-w-0">
                @foreach (request()->except(['q', 'page', 'per_page']) as $kunci => $nilai)
                    @continue(str_ends_with((string) $kunci, '_page') || is_array($nilai))
                    <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">
                @endforeach
                <label class="flex h-11 min-w-0 items-center gap-3 rounded-lg border border-coffee-200 bg-coffee-50 px-3 sm:w-64 dark:border-gray-700 dark:bg-gray-900">
                    <span class="sr-only">Cari</span>
                    <span class="shrink-0 text-gray-500 dark:text-gray-400" aria-hidden="true">
                        <svg class="size-4" viewBox="0 0 20 20" fill="none">
                            <path d="M9.167 15.833a6.667 6.667 0 100-13.333 6.667 6.667 0 000 13.333zM17.5 17.5l-3.625-3.625" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $searchPlaceholder }}"
                           class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-0 focus:outline-hidden dark:text-white/90 dark:placeholder:text-gray-500">
                </label>
            </form>
        @endif

        @if ($action !== null || isset($slot))
            <div class="flex flex-wrap items-center gap-2">{{ $action }}{{ $slot }}</div>
        @endif
    </div>
</div>
