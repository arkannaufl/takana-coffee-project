@props(['href'])

{{-- Tombol unduh Excel: ikon dokumen hijau + label "Excel" (bukan "XLSX"). --}}
<x-ui.btn :href="$href" variant="secondary" {{ $attributes }}>
    <svg class="size-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z" fill="#1D6F42"/>
        <path d="M14 3v5h5" fill="#136233"/>
        <path d="M9.3 11.8 11.9 16M11.9 11.8 9.3 16" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/>
        <path d="M13.6 11.8h3.2M13.6 13.9h3.2M13.6 16h3.2" stroke="#fff" stroke-width="1.1" stroke-linecap="round" opacity=".85"/>
    </svg>
    Excel
</x-ui.btn>
