@props([
    'items' => [],
])

<div class="mb-6 flex justify-end">
    <nav aria-label="Breadcrumb">
        <ol class="flex items-center gap-1.5">
            @foreach ($items as $index => $item)
                @if ($index > 0)
                    <li class="text-gray-400" aria-hidden="true">
                        <svg class="size-4 text-gray-400 rtl:rotate-180" viewBox="0 0 17 16" fill="none" aria-hidden="true">
                            <path d="M6.077 12.667 10.243 8.5 6.077 4.334" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </li>
                @endif
                <li>
                    @if (! empty($item['url']))
                        <a href="{{ $item['url'] }}" class="-my-2 inline-flex items-center gap-1.5 py-2 text-sm text-gray-600 dark:text-gray-400">
                            {{ $item['label'] }}
                        </a>
                    @else
                        <span class="text-sm text-gray-800 dark:text-white/90">{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
</div>
