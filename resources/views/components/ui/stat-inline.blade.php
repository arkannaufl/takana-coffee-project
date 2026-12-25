@props([
    'count',
    'label',
    'icon' => 'item',
])

{{-- Kartu angka di sisi kanan kartu judul halaman, meniru master-data-intro demo. --}}
<div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-xl border border-coffee-200 bg-coffee-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-900']) }}>
    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-coffee-200 text-brand-700 dark:bg-brand-700 dark:text-brand-300" aria-hidden="true">
        <svg class="size-5" viewBox="0 0 24 24" fill="none">
            @switch($icon)
                @case('branch')
                    <path d="M3.75 20.25h16.5M5.25 20.25V9.75L12 4.5l6.75 5.25v10.5M9 20.25v-6h6v6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    @break
                @case('user')
                    <path d="M12 12a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5ZM4.5 20.25a7.5 7.5 0 0 1 15 0" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    @break
                @case('cash')
                    <path d="M3.75 7.5h16.5v9H3.75zM7.5 12h.01M16.5 12h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    @break
                @case('document')
                    <path d="M6.75 3.75h7.5l3 3v13.5h-10.5zM9.75 9h4.5M9.75 12.75h4.5M9.75 16.5h2.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    @break
                @case('calendar')
                    <path d="M6.75 4.5v3M17.25 4.5v3M3.75 9h16.5M4.5 6.75h15v13.5h-15z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    @break
                @case('star')
                    <path d="m12 4.5 2.35 4.76 5.25.76-3.8 3.7.9 5.23L12 16.5l-4.7 2.45.9-5.23-3.8-3.7 5.25-.76z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    @break
                @default
                    <path d="m3.75 7.5 8.25-3.75 8.25 3.75L12 11.25 3.75 7.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    <path d="M3.75 7.5v9L12 20.25l8.25-3.75v-9M12 11.25v9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            @endswitch
        </svg>
    </span>
    <div>
        <p class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ number_format((float) $count, 0, ',', '.') }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</p>
    </div>
</div>
