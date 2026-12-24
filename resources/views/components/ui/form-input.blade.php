@props([
    'id',
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'required' => false,
    'withPasswordToggle' => false,
    'checked' => false,
])

@if ($type === 'checkbox')
    <label for="{{ $id }}" class="flex cursor-pointer items-center gap-3 text-sm font-medium text-gray-700 dark:text-gray-400">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="checkbox"
            value="1"
            @checked($checked)
            {{ $attributes->merge(['class' => 'size-5 shrink-0 rounded-md border-gray-300 accent-brand-600 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900']) }}
        >
        {{ $label }} @if ($required)<span class="text-red-500">*</span>@endif
    </label>
@else
    <div>
        <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
            {{ $label }} @if ($required)<span class="text-red-500">*</span>@endif
        </label>
        <div @class(['relative' => $withPasswordToggle])>
            <input
                id="{{ $id }}"
                name="{{ $name }}"
                type="{{ $type }}"
                value="{{ $value }}"
                @required($required)
                placeholder="{{ $placeholder }}"
                {{ $attributes->merge(['class' => 'h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs outline-none placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800'
                    . ($withPasswordToggle ? ' pe-11' : '')
                    . ($errors->has($name) ? ' border-red-500 focus:border-red-500 focus:ring-red-500/10' : ' border-gray-300')]) }}
            >
            @if ($withPasswordToggle)
                <button type="button" data-password-toggle aria-controls="{{ $id }}" aria-label="Tampilkan kata sandi"
                        class="absolute top-1/2 right-4 z-20 -translate-y-1/2 text-gray-600 dark:text-gray-400">
                    <svg data-password-eye-open class="size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M2.5 10s2.7-5 7.5-5 7.5 5 7.5 5-2.7 5-7.5 5-7.5-5-7.5-5Z" stroke="currentColor" stroke-width="1.5"/>
                        <circle cx="10" cy="10" r="2.25" stroke="currentColor" stroke-width="1.5"/>
                    </svg>
                    <svg data-password-eye-off class="hidden size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="m3 3 14 14M8.5 5.2A7.8 7.8 0 0 1 10 5c4.8 0 7.5 5 7.5 5a10.3 10.3 0 0 1-2.1 2.8M11.7 14.8c-.55.13-1.12.2-1.7.2-4.8 0-7.5-5-7.5-5a10.4 10.4 0 0 1 2.25-2.95M8.2 8.2a2.5 2.5 0 0 0 3.6 3.6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </button>
            @endif
        </div>
        @error($name)
            <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>
@endif
