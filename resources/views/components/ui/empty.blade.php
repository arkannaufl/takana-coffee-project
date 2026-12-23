@props([
    'title' => 'Belum ada data',
    'icon' => true,
    'height' => 'h-40',
])

<div {{ $attributes->merge(['class' => "flex {$height} flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-coffee-200 bg-coffee-50 px-6 text-center dark:border-gray-700 dark:bg-gray-800"]) }}>
    @if ($icon)
        <svg class="size-6 text-gray-400 dark:text-gray-500" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M4 7h16M4 12h10M4 17h7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
        </svg>
    @endif

    <p class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ $title }}</p>

    @if (! $slot->isEmpty())
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $slot }}</p>
    @endif

    @isset($action)
        <div class="mt-2">{{ $action }}</div>
    @endisset
</div>
