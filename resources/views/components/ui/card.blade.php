@props([
    'title' => null,
    'description' => null,
    'padding' => 'p-5 sm:p-6',
    'tone' => 'coffee',
])

@php
    $surface = $tone === 'white'
        ? 'border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3'
        : 'border-coffee-200 bg-coffee-100 dark:border-coffee-800 dark:bg-coffee-card';
@endphp

<section {{ $attributes->merge(['class' => "rounded-2xl border {$surface} {$padding}"]) }}>
    @if ($title || isset($action))
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $description }}</p>
                @endif
            </div>
            @isset($action)
                <div class="flex shrink-0 items-center gap-2">{{ $action }}</div>
            @endisset
        </div>
    @endif

    {{ $slot }}
</section>
