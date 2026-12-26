@props([
    'type' => 'error',
    'title',
    'message',
    'duration' => 6000,
    'dismissible' => true,
])

@php
    $palette = match ($type) {
        'success' => [
            'border' => 'border-green-500/80 dark:border-green-500/30',
            'icon' => 'text-green-500 dark:text-green-400',
            'background' => 'bg-green-50',
        ],
        'warning' => [
            'border' => 'border-amber-500/80 dark:border-amber-500/30',
            'icon' => 'text-amber-500 dark:text-amber-400',
            'background' => 'bg-amber-50',
        ],
        'info' => [
            'border' => 'border-blue-500/80 dark:border-blue-500/30',
            'icon' => 'text-blue-500 dark:text-blue-400',
            'background' => 'bg-blue-50',
        ],
        default => [
            'border' => 'border-red-500/80 dark:border-red-500/30',
            'icon' => 'text-red-500 dark:text-red-400',
            'background' => 'bg-red-50',
        ],
    };
@endphp

<div data-toast
     data-duration="{{ $duration }}"
     role="alert"
     aria-live="assertive"
     class="pointer-events-auto w-full max-w-sm transition-all duration-300">
    <div class="rounded-xl border {{ $palette['border'] }} {{ $palette['background'] }} p-4 shadow-2xl dark:bg-gray-900">
        <div class="flex items-start gap-3">
            <div class="mt-0.5 {{ $palette['icon'] }}">
                @if ($type === 'success')
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8 12 2.5 2.5L16 9"/>
                    </svg>
                @elseif ($type === 'warning')
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 9v4m0 4h.01"/>
                        <path d="M10.3 3.8 2.7 17a2 2 0 0 0 1.75 3h15.1a2 2 0 0 0 1.75-3L13.7 3.8a2 2 0 0 0-3.4 0Z"/>
                    </svg>
                @elseif ($type === 'info')
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 11v5m0-8h.01"/>
                    </svg>
                @else
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 16h.01M12 8v4"/>
                        <path d="M15.312 2a2 2 0 0 1 1.414.586l4.688 4.688A2 2 0 0 1 22 8.688v6.624a2 2 0 0 1-.586 1.414l-4.688 4.688A2 2 0 0 1 15.312 22H8.688a2 2 0 0 1-1.414-.586l-4.688-4.688A2 2 0 0 1 2 15.312V8.688a2 2 0 0 1 .586-1.414l4.688-4.688A2 2 0 0 1 8.688 2z"/>
                    </svg>
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
                <p class="mt-1 text-sm leading-5 text-gray-600 dark:text-gray-400">{{ $message }}</p>
            </div>
            @if ($dismissible)
            <button type="button" data-toast-close aria-label="Tutup notifikasi"
                    class="-m-2 inline-flex size-9 shrink-0 items-center justify-center rounded-full text-gray-500 transition hover:bg-black/5 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-gray-100">
                <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"
                     stroke-linecap="round" aria-hidden="true">
                    <path d="M5 5l10 10M15 5 5 15"/>
                </svg>
            </button>
            @endif
        </div>
    </div>
</div>
