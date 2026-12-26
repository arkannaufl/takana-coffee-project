@props(['href'])

@php($maskId = 'excel-'.Illuminate\Support\Str::random(8))

{{-- Tombol unduh Excel: label "Export Excel" lalu ikon garis di kanan teks.
     Ikon mengikuti logo Excel (panel belakang berpita + kotak "X" di depan)
     tetapi digambar stroke agar selaras ikon sidebar. Masker membuat celah di
     panel belakang supaya garisnya tidak bertabrakan dengan kotak depan.
     Pita sengaja 2 baris: pada 20px, 3 pita menyatu jadi satu blok. --}}
<x-ui.btn :href="$href" variant="secondary" {{ $attributes }}>
    Export Excel
    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <defs>
            <mask id="{{ $maskId }}">
                <rect width="24" height="24" fill="#fff" />
                <rect x="0.9" y="6" width="13.8" height="16.2" rx="3" fill="#000" />
            </mask>
        </defs>
        <g mask="url(#{{ $maskId }})">
            {{-- panel belakang + pita baris --}}
            <rect x="8.2" y="2.8" width="13" height="12" rx="2.4" />
            <path d="M12.6 6.4h7.4M12.6 9.6h7.4" />
        </g>
        {{-- kotak depan + huruf X --}}
        <rect x="2.7" y="7.8" width="10.2" height="12.6" rx="2.1" />
        <path d="M5.7 12.7l3.8 3.8M9.5 12.7l-3.8 3.8" />
    </svg>
</x-ui.btn>
