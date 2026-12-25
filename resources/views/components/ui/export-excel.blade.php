@props(['href'])

{{-- Tombol unduh Excel: label "Export Excel" + ikon garis (stroke) agar selaras ikon sidebar. --}}
<x-ui.btn :href="$href" variant="secondary" {{ $attributes }}>
    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M19.5 8.25V18a1.5 1.5 0 0 1-1.5 1.5H6A1.5 1.5 0 0 1 4.5 18V6A1.5 1.5 0 0 1 6 4.5h9.75L19.5 8.25Z" />
        <path d="M15.75 4.5v3.75H19.5" />
        <path d="M8.25 12.75h7.5v4.5h-7.5v-4.5Z" />
        <path d="M8.25 15h7.5M12 12.75v4.5" />
    </svg>
    Export Excel
</x-ui.btn>
