@props([
    'tone' => 'amber',
])

@php
    // Dasar badge demo (semua tone ber-ring). Tone netral tidak memakai ring.
    $tones = [
        'amber' => 'inline-flex whitespace-nowrap rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-700 ring-1 ring-amber-600/10 ring-inset dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20',
        'green' => 'inline-flex whitespace-nowrap rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700 ring-1 ring-green-600/10 ring-inset dark:bg-green-500/10 dark:text-green-300 dark:ring-green-400/20',
        'red' => 'inline-flex whitespace-nowrap rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-700 ring-1 ring-red-600/10 ring-inset dark:bg-red-500/10 dark:text-red-300 dark:ring-red-400/20',
        'brand' => 'inline-flex whitespace-nowrap rounded-full bg-brand-100 px-2.5 py-1 text-xs font-medium text-brand-700 ring-1 ring-brand-600/10 ring-inset dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-400/20',
        'gray' => 'inline-flex whitespace-nowrap rounded-full bg-coffee-200 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    ];
@endphp

<span {{ $attributes->merge(['class' => $tones[$tone] ?? $tones['gray']]) }}>{{ $slot }}</span>
