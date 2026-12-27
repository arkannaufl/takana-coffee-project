@php
    // Kerangka halaman galat. Dipakai 401/403/404/419/429/500/503 agar tampilan
    // terang & gelap konsisten dengan halaman lain (cookie theme dibaca di server).
    $kode = $kode ?? '404';
    $judul = $judul ?? 'Halaman tidak ditemukan';
    $pesan = $pesan ?? 'Halaman yang Anda cari tidak tersedia atau sudah dipindahkan.';
    // Ilustrasi memakai kode galatnya sendiri selama file-nya tersedia
    // (images/error/403.svg, 404.svg, 500.svg, 503.svg), jadi halaman 403
    // menampilkan angka 403 dan halaman 404 menampilkan angka 404.
    $gambar = $kode;

    if (! file_exists(public_path("images/error/{$gambar}.svg"))) {
        $gambar = '404';
    }
@endphp
<!DOCTYPE html>
<html lang="id" @if (request()->cookie('theme') === 'dark') class="dark" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $kode }} | Takana Coffee</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/logo/favicon-32.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('images/logo/takana_logo-180.png') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-coffee-50 font-poppins text-gray-800 dark:bg-coffee-900 dark:text-gray-100">
    <div class="relative z-1 flex min-h-screen flex-col items-center justify-center overflow-hidden p-6">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top,var(--color-coffee-200),transparent_60%)] dark:bg-[radial-gradient(circle_at_top,var(--color-brand-900),transparent_60%)]"
             aria-hidden="true"></div>

        <div class="relative mx-auto w-full max-w-60.5 text-center sm:max-w-118">
            <p class="mb-2 text-sm font-semibold tracking-widest text-gray-500 uppercase dark:text-gray-400">{{ $kode }}</p>
            <h1 class="mb-8 text-2xl font-bold text-gray-800 xl:text-[64px] dark:text-white/90">{{ $judul }}</h1>

            <img src="{{ asset('images/error/'.$gambar.'.svg') }}" alt="" class="mx-auto block dark:hidden" width="472" height="152">
            <img src="{{ asset('images/error/'.$gambar.'-dark.svg') }}" alt="" class="mx-auto hidden dark:block" width="472" height="152">

            <p class="mt-10 mb-6 text-base text-gray-700 sm:text-lg dark:text-gray-400">{{ $pesan }}</p>

            <a href="{{ url('/') }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-3.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-all hover:bg-gray-50 hover:text-gray-800 focus-visible:ring-3 focus-visible:ring-gray-300/50 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white">
                Kembali ke Beranda
            </a>
        </div>

        <p class="absolute inset-s-1/2 bottom-6 -translate-x-1/2 text-center text-sm text-gray-500 rtl:translate-x-1/2 dark:text-gray-400">
            &copy; {{ now()->year }} - Takana Coffee
        </p>
    </div>
</body>
</html>
