<!doctype html>
<html lang="id"@if (request()->cookie('theme') === 'dark') class="dark"@endif>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Sistem Manajemen Takana Kopi</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/logo/favicon-32.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('images/logo/takana_logo-180.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-poppins text-gray-800 dark:bg-gray-950">
<main class="relative flex min-h-screen w-full flex-col lg:flex-row">
    <section class="relative z-10 flex min-h-screen w-full flex-1 items-center justify-center overflow-hidden p-4 sm:p-8 lg:w-1/2">
        <img src="{{ asset('images/background/takana_bg.png') }}" alt="" aria-hidden="true"
             class="absolute inset-0 h-full w-full scale-110 object-cover blur-sm">
        <div class="absolute inset-0 bg-white/45 dark:bg-gray-950/78"></div>

        <div class="relative z-10 w-full max-w-md rounded-2xl border border-gray-200/80 bg-white/90 p-7 shadow-xl backdrop-blur-md sm:p-9 dark:border-gray-800 dark:bg-gray-900/92">
            <div class="mb-5 sm:mb-8">
                <h1 class="mb-2 text-3xl font-semibold text-gray-800 dark:text-white/90">Login</h1>
                <p class="text-sm text-gray-600 dark:text-gray-400">Masukkan email dan kata sandi Anda untuk masuk.</p>
            </div>

            <form method="POST" action="{{ route('login') }}" novalidate class="space-y-5">
                @csrf

                <x-ui.form-input id="email" name="email" type="email" label="Email" :value="old('email')" placeholder="Masukan email anda" required autofocus />
                <x-ui.form-input id="password" name="password" type="password" label="Kata sandi" placeholder="Masukkan kata sandi anda" required :with-password-toggle="true" />

                <button type="submit"
                        class="flex h-11 w-full items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                    Login
                </button>
            </form>
        </div>
    </section>

    @if ($errors->any())
        <x-ui.toast-stack>
            <x-ui.toast
                type="error"
                title="Login gagal"
                :message="$errors->first()"
                :duration="8000"
            />
        </x-ui.toast-stack>
    @endif

    <section class="relative hidden h-screen w-full items-center justify-center bg-brand-950 lg:grid lg:w-1/2 dark:bg-gray-950">
        <img src="{{ asset('images/shape/grid-01.svg') }}" alt="" aria-hidden="true"
             class="absolute top-0 right-0 w-full max-w-62.5 opacity-70 xl:max-w-112.5">
        <img src="{{ asset('images/shape/grid-01.svg') }}" alt="" aria-hidden="true"
             class="absolute bottom-0 left-0 w-full max-w-62.5 rotate-180 opacity-70 xl:max-w-112.5">
        <div class="relative z-10 flex flex-col items-center">
            <img src="{{ asset('images/logo/takana_logo.png') }}" alt="Takana Coffee"
                 class="mb-6 size-32 rounded-xl bg-white object-contain p-2">
            <p class="text-center text-2xl font-semibold text-brand-50 dark:text-white/90">
                Sistem Manajemen Takana Kopi
            </p>
            <p class="mt-3 text-center max-w-md text-gray-400 dark:text-white/60">
                Operasional Multi-Cabang, Inventori Bahan, Pengajuan Belanja, Kas Harian, Shift, dan Presensi Karyawan.
            </p>
            <p class="mt-3 text-sm text-center max-w-md text-gray-400 dark:text-white/60">
                <a href="https://www.instagram.com/takana.coffee/" target="_blank" class="text-brand-500 hover:underline dark:text-brand-400">@takana.coffee</a>
            </p>
        </div>
    </section>

    <button type="button" data-theme-toggle
            aria-label="Ubah tema"
            class="fixed right-6 bottom-6 z-50 hidden size-14 items-center justify-center rounded-full bg-brand-500 text-white transition-colors hover:bg-brand-600 sm:inline-flex">
        <svg data-theme-sun class="size-6 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
        </svg>
        <svg data-theme-moon class="hidden size-6 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
        </svg>
    </button>
</main>
</body>
</html>
