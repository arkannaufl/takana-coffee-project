@props([
    'paginator',
    // Jumlah nomor halaman yang tampil sekaligus, sama dengan demo (visiblePageCount = 5).
    'window' => 5,
])

@php
    $current = $paginator->currentPage();
    $last = max(1, $paginator->lastPage());
    $total = $paginator->total();
    $perPage = $paginator->perPage();
    $dari = $total === 0 ? 0 : $paginator->firstItem();
    $sampai = $total === 0 ? 0 : $paginator->lastItem();

    // Jendela nomor halaman bergeser seperti demo: maksimal 5 nomor, tidak pernah
    // melewati halaman terakhir.
    $awal = max(1, min($current - (int) floor($window / 2), $last - $window + 1));
    $nomor = collect(range($awal, min($last, $awal + $window - 1)));

    // Semua penanda halaman dibuang saat ukuran halaman diganti supaya tidak
    // tersisa nomor halaman lama (termasuk paginator bernama seperti `akun_page`).
    $filter = collect(request()->query())
        ->reject(fn ($nilai, $kunci) => $kunci === 'page' || $kunci === 'per_page' || str_ends_with($kunci, '_page'))
        ->all();

    $tombolNav = 'inline-flex size-9 items-center justify-center rounded-lg text-gray-500 transition-colors hover:bg-coffee-100 disabled:cursor-not-allowed disabled:opacity-40 dark:text-gray-400 dark:hover:bg-gray-800';
    $halamanBiasa = 'inline-flex size-9 items-center justify-center rounded-lg text-sm font-medium text-gray-600 transition-colors hover:bg-coffee-100 dark:text-gray-300 dark:hover:bg-gray-800';
    $halamanAktif = 'inline-flex size-9 items-center justify-center rounded-lg bg-brand-500 text-sm font-medium text-white dark:bg-brand-300 dark:text-brand-950';
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 border-t border-coffee-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 dark:border-gray-800']) }}>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-gray-500 dark:text-gray-400">
        <form method="GET" action="{{ request()->url() }}" class="flex items-center gap-2">
            @foreach ($filter as $kunci => $nilai)
                @foreach (is_array($nilai) ? $nilai : [$nilai] as $satuNilai)
                    <input type="hidden" name="{{ $kunci }}{{ is_array($nilai) ? '[]' : '' }}" value="{{ $satuNilai }}">
                @endforeach
            @endforeach
            <label class="flex items-center gap-2">
                <span>Baris per halaman</span>
                <span class="relative inline-flex">
                    <select name="per_page" aria-label="Baris per halaman" onchange="this.form.submit()"
                            class="h-9 w-20 rounded-lg border border-coffee-200 bg-coffee-50 py-1 pl-2.5 pr-7 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        @foreach (\App\Support\PerPage::OPTIONS as $pilihan)
                            <option value="{{ $pilihan }}" @selected($perPage === $pilihan)>{{ $pilihan }}</option>
                        @endforeach
                    </select>
                </span>
            </label>
            <noscript>
                <button type="submit" class="text-sm font-medium text-brand-600 underline dark:text-brand-300">Terapkan</button>
            </noscript>
        </form>

        <span class="flex items-center gap-1">
            <span>Menampilkan</span>
            <span>{{ $dari }}</span>
            <span>-</span>
            <span>{{ $sampai }}</span>
            <span>dari</span>
            <span>{{ $total }}</span>
        </span>
    </div>

    <nav class="flex items-center gap-1" aria-label="Navigasi halaman tabel">
        @if ($paginator->onFirstPage())
            <button type="button" disabled aria-label="Halaman sebelumnya" class="{{ $tombolNav }}">
                <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M12.5 15l-5-5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="{{ $tombolNav }}">
                <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M12.5 15l-5-5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </a>
        @endif

        @foreach ($nomor as $halaman)
            @if ($halaman === $current)
                <span class="{{ $halamanAktif }}" aria-current="page">{{ $halaman }}</span>
            @else
                <a href="{{ $paginator->url($halaman) }}" class="{{ $halamanBiasa }}" aria-label="Ke halaman {{ $halaman }}">{{ $halaman }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="{{ $tombolNav }}">
                <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="m7.5 5 5 5-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </a>
        @else
            <button type="button" disabled aria-label="Halaman berikutnya" class="{{ $tombolNav }}">
                <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="m7.5 5 5 5-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>
        @endif
    </nav>
</div>
