@props([
    'name',
    'path' => null,
    'size' => 'size-11',
    'rounded' => 'rounded-full',
])

@php
    $initials = collect(preg_split('/\s+/', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

@if ($path)
    <img src="{{ \Illuminate\Support\Facades\Storage::url($path) }}" alt="{{ $name }}"
         {{ $attributes->merge(['class' => "$size $rounded object-cover"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$size $rounded inline-flex items-center justify-center bg-brand-100 font-semibold text-brand-700 " . (str_contains($size, 'size-20') || str_contains($size, 'size-24') ? 'text-2xl' : 'text-sm') . " dark:bg-brand-500/20 dark:text-brand-200"]) }}>
        {{ $initials ?: 'U' }}
    </span>
@endif
