@props(['reset' => null])

{{-- Baris aksi filter: tombol Saring dan Atur ulang di kiri, aksi halaman di kanan.
     Dipisahkan garis atas supaya area filter dan area aksi tidak bercampur dalam satu baris. --}}
<div {{ $attributes->merge(['class' => 'col-span-full w-full flex flex-col gap-3 border-t border-coffee-200 pt-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between']) }}>
    <div class="flex flex-wrap items-center gap-2">
        <button type="submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <circle cx="10.5" cy="10.5" r="6.75" />
                <path d="m15.5 15.5 4.2 4.2" />
            </svg>
            Saring
        </button>

        @if ($reset)
            <x-ui.btn :href="$reset" variant="secondary">Atur ulang</x-ui.btn>
        @endif
    </div>

    @if (! $slot->isEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
