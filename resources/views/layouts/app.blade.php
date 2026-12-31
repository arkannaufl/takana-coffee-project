<!doctype html>
<html lang="id"@if (request()->cookie('theme') === 'dark') class="dark"@endif>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Takana Coffee')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/logo/favicon-32.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('images/logo/takana_logo-180.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-coffee-50 font-poppins text-gray-800 dark:bg-coffee-900 dark:text-gray-100">
@php
    $notificationQuery = \App\Models\LoginNotification::query()->with('user')->latest();
    if (auth()->check() && auth()->user()->role === 'admin') {
        $notificationQuery->whereIn('role', ['manager', 'staf', 'admin_compro']);
    } elseif (auth()->check()) {
        $notificationQuery->where('user_id', auth()->id());
    } else {
        $notificationQuery->whereRaw('1 = 0');
    }
    $loginNotifications = $notificationQuery->limit(20)->get();
    $unreadLoginNotifications = $loginNotifications->whereNull('read_at')->count();
@endphp
<div class="flex h-screen overflow-hidden">
    <div data-sidebar-backdrop class="pointer-events-none fixed inset-0 z-60 bg-gray-900/50 opacity-0 backdrop-blur-xs transition-opacity duration-300 xl:hidden"></div>
    <aside id="sidebar-nav" data-sidebar data-collapsed="{{ request()->cookie('sidebar') === 'collapsed' ? 'true' : 'false' }}"
           class="fixed top-0 left-0 z-70 flex h-screen w-80 shrink-0 -translate-x-full flex-col border-r border-brand-900 bg-brand-800 px-5 transition-all duration-300 xl:static xl:translate-x-0">
        <div data-sidebar-brand class="sidebar-header flex items-center gap-2 pt-5 pb-8">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2">
                <span class="sr-only">Takana Coffee</span>
                <span class="logo logo-full flex items-center gap-2 whitespace-nowrap text-brand-50">
                    <img src="{{ asset('images/logo/takana_logo.png') }}" alt=""
                         class="size-8 shrink-0 rounded-md bg-white object-contain p-0.5">
                    <span data-sidebar-label class="truncate text-lg font-semibold tracking-tight">Takana Coffee</span>
                </span>
                <span class="logo-icon size-8 items-center justify-center">
                    <img src="{{ asset('images/logo/takana_logo.png') }}" alt=""
                         class="size-8 rounded-md bg-white object-contain p-0.5">
                </span>
            </a>
        </div>

        <nav data-sidebar-nav class="no-scrollbar flex-1 overflow-y-auto" aria-label="Navigasi utama">
            @include('partials.sidebar')
        </nav>
    </aside>

    <div data-scroll-area class="relative flex min-w-0 flex-1 flex-col overflow-y-auto">
        {{-- Header mengikuti takana-demo-ui: tinggi datang dari padding (py-3 / xl:py-4),
             bukan h-16, supaya ukuran tombol 40/44px dan jarak antar elemen sama. --}}
        <header class="sticky top-0 z-50 flex w-full shrink-0 border-coffee-200 bg-coffee-50 xl:border-b dark:border-coffee-800 dark:bg-coffee-card">
            <div class="flex grow flex-col items-center justify-between xl:flex-row xl:px-6">
                <div class="flex w-full items-center justify-between gap-2 border-b border-gray-200 px-3 py-3 sm:gap-4 xl:justify-normal xl:border-b-0 xl:px-0 xl:py-4 dark:border-gray-800">
                    <button type="button" data-sidebar-toggle aria-controls="sidebar-nav"
                            aria-expanded="{{ request()->cookie('sidebar') === 'collapsed' ? 'false' : 'true' }}"
                            aria-label="Buka atau tutup menu samping"
                            class="group/button relative inline-flex size-10 shrink-0 items-center justify-center rounded-[10px] border border-gray-300 bg-transparent text-gray-500 shadow-theme-xs transition-all select-none hover:bg-gray-50 hover:text-gray-800 focus-visible:ring-3 focus-visible:ring-gray-300/50 focus-visible:outline-hidden active:translate-y-px lg:size-11 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-white">
                        <svg data-sidebar-close-icon class="hidden size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18M6 6l12 12"/>
                        </svg>
                        <svg data-sidebar-menu-icon class="size-auto rtl:-scale-x-100" width="16" height="12" viewBox="0 0 16 12" fill="none" aria-hidden="true">
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M.583 1A.75.75 0 0 1 1.333.25h13.334a.75.75 0 0 1 0 1.5H1.333A.75.75 0 0 1 .583 1Zm0 10a.75.75 0 0 1 .75-.75h13.334a.75.75 0 0 1 0 1.5H1.333a.75.75 0 0 1-.75-.75Zm.75-5.75A.75.75 0 0 0 .583 6c0 .414.336.75.75.75H8A.75.75 0 0 0 8 5.25H1.333Z" fill="currentColor"/>
                        </svg>
                    </button>

                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-brand-800 xl:hidden dark:text-brand-50">
                        <img src="{{ asset('images/logo/takana_logo.png') }}" alt="" class="size-8 shrink-0 rounded-md bg-white object-contain p-0.5">
                        <span class="text-lg font-semibold tracking-tight">Takana Coffee</span>
                    </a>

                    <button type="button" data-header-apps-toggle aria-label="Buka atau tutup menu aplikasi"
                            class="inline-flex size-10 shrink-0 items-center justify-center rounded-[10px] border-none bg-transparent text-gray-700 transition-all select-none hover:bg-gray-50 hover:text-gray-800 focus-visible:ring-3 focus-visible:ring-gray-300/50 focus-visible:outline-hidden xl:hidden dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-white">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="1" />
                            <circle cx="19" cy="12" r="1" />
                            <circle cx="5" cy="12" r="1" />
                        </svg>
                    </button>

                    {{-- Pencarian: demo pakai ⌘K sebagai hiasan; di sini menyaring tautan
                         sidebar yang memang dirender untuk role pengguna, Enter membuka hasil pertama. --}}
                    <div class="hidden xl:block">
                        <form data-global-search role="search" autocomplete="off">
                            <div class="relative xl:w-107.5">
                                <div class="relative flex h-11 w-full min-w-0 items-center rounded-[10px] border border-gray-200 bg-transparent shadow-theme-xs outline-hidden transition-colors focus-within:border-brand-300 focus-within:ring-3 focus-within:ring-brand-500/20 dark:border-gray-800 dark:bg-white/3 dark:focus-within:border-brand-500/40">
                                    <div class="flex h-auto items-center justify-center gap-2 py-1.5 ps-3.5 text-sm font-medium text-gray-500 select-none dark:text-gray-400">
                                        <svg class="size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                            <path d="M14.382 14.383l3.325 3.326m-1.249-8.334a7.082 7.082 0 0 1-7.083 7.081 7.082 7.082 0 1 1 0-14.163 7.082 7.082 0 0 1 7.083 7.082Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                    <input data-global-search-input type="text" placeholder="Cari atau ketik perintah..."
                                           class="h-full flex-1 rounded-none border-0 bg-transparent px-2 text-sm text-gray-800 shadow-none ring-0 outline-hidden placeholder:text-gray-400 focus:ring-0 dark:text-white/90 dark:placeholder:text-white/30">
                                    <div class="flex h-auto items-center justify-center gap-2 py-1.5 pe-3.5 text-sm font-medium text-gray-500 select-none dark:text-gray-400">
                                        <span class="inline-flex h-5.5 w-fit shrink-0 items-center justify-center gap-0.5 rounded-lg border border-gray-200 bg-gray-50 px-1.75 py-[4.5px] text-xs font-medium tracking-[-0.2px] whitespace-nowrap text-gray-500 dark:border-gray-800 dark:bg-white/3 dark:text-gray-400">
                                            <span>⌘</span><span>K</span>
                                        </span>
                                    </div>
                                </div>
                                <div data-global-search-results
                                     class="absolute top-full left-0 z-50 mt-2 hidden max-h-80 w-full flex-col overflow-y-auto rounded-xl border border-gray-200 bg-white p-1.5 shadow-theme-lg dark:border-gray-800 dark:bg-coffee-card"></div>
                            </div>
                        </form>
                    </div>
                </div>

                <div data-header-apps class="hidden w-full items-center justify-between gap-4 px-5 py-4 shadow-theme-md xl:flex xl:justify-end xl:px-0 xl:shadow-none">
                    <div class="flex items-center gap-2 2xsm:gap-3">
                        <button type="button" data-theme-toggle aria-label="Ubah tema"
                                class="relative inline-flex size-11 shrink-0 items-center justify-center rounded-[10px] border border-gray-300 bg-transparent text-gray-700 shadow-theme-xs transition-all select-none hover:bg-gray-50 hover:text-gray-800 focus-visible:ring-3 focus-visible:ring-gray-300/50 focus-visible:outline-hidden active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white">
                            <svg data-theme-sun class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <circle cx="12" cy="12" r="4" />
                                <path d="M12 2v2m0 16v2M4.22 4.22l1.42 1.42m12.72 12.72 1.42 1.42M2 12h2m16 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" stroke-linecap="round" />
                            </svg>
                            <svg data-theme-moon class="hidden size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path d="M6.247 6.668a6.668 6.668 0 0 0 11.207 4.885A7.708 7.708 0 1 1 8.03 2.129a6.645 6.645 0 0 0-1.783 4.54Z" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>

                        <div class="relative" data-notification>
                            <button type="button" data-notification-toggle aria-label="Buka pemberitahuan"
                                    class="relative inline-flex size-11 shrink-0 items-center justify-center rounded-[10px] border border-gray-300 bg-transparent text-gray-700 shadow-theme-xs transition-all select-none hover:bg-gray-50 hover:text-gray-800 focus-visible:ring-3 focus-visible:ring-gray-300/50 focus-visible:outline-hidden active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white">
                                @if ($unreadLoginNotifications > 0)
                                    <span class="absolute -top-0.5 right-0 z-10 flex size-2 translate-x-1/2">
                                        <span class="absolute inline-flex size-full animate-ping rounded-full bg-orange-400 opacity-75"></span>
                                        <span class="relative size-2 rounded-full bg-orange-400"></span>
                                    </span>
                                @endif
                                <svg class="size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M9.861 1.876v1.25m0 0a5.625 5.625 0 0 1 5.625 5.625v6.041H4.236V8.751a5.625 5.625 0 0 1 5.625-5.625Zm-1.25 14.166h2.5m-7.917-2.5h13.334" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>
                            <div data-notification-menu class="fixed top-0 left-0 z-50 hidden w-87.5 max-w-[calc(100vw-1rem)] origin-top-right flex-col gap-1 overflow-hidden rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg outline-none sm:w-90.25 dark:border-gray-800 dark:bg-coffee-card">
                                <div class="flex items-center justify-between pb-3">
                                    <h2 class="text-title-sm font-semibold text-gray-800 dark:text-gray-200">Pemberitahuan</h2>
                                    <button type="button" data-notification-toggle aria-label="Tutup pemberitahuan" class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg border-none bg-transparent text-gray-700 transition-all hover:bg-gray-50 hover:text-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white">
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                    </button>
                                </div>
                                <div class="-mx-3 h-px bg-gray-100 dark:bg-gray-700"></div>
                                <div class="custom-scrollbar flex h-96 max-h-96 flex-col overflow-y-auto pe-2">
                                    @forelse ($loginNotifications as $loginNotification)
                                        @php($notificationUser = $loginNotification->user)
                                        <a href="javascript:void(0)" class="group/dropdown-menu-item flex items-start gap-3 rounded-lg p-3 transition-colors {{ is_null($loginNotification->read_at) ? 'bg-brand-50/70 dark:bg-white/5' : '' }} hover:bg-gray-100 dark:hover:bg-white/5">
                                            <div class="relative flex size-10 shrink-0 select-none">
                                                <x-ui.avatar :name="$notificationUser?->name ?: 'User'" :path="$notificationUser?->avatar_path" size="size-10" />
                                                @if (is_null($loginNotification->read_at))
                                                    <span class="absolute top-0 right-0 z-10 size-2.5 rounded-full bg-green-500 ring-2 ring-white dark:ring-black"></span>
                                                @endif
                                            </div>
                                            <span class="block min-w-0 flex-1 text-start">
                                                <span class="mb-1.5 block text-sm leading-5 text-gray-600 dark:text-gray-400">
                                                    <span class="font-medium text-gray-800 dark:text-white/90">{{ $notificationUser?->name ?: 'Pengguna' }}</span>
                                                    berhasil login sebagai
                                                    <span class="font-medium text-gray-800 dark:text-white/90">{{ $notificationUser?->roleLabel() }}</span>
                                                </span>
                                                <span class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                                                    <span>Login</span>
                                                    <span class="size-1 rounded-full bg-gray-400"></span>
                                                    <span>{{ $loginNotification->created_at->diffForHumans() }}</span>
                                                </span>
                                            </span>
                                        </a>
                                        @unless ($loop->last)
                                            <div class="my-0.5 h-px bg-gray-100 dark:bg-gray-700"></div>
                                        @endunless
                                    @empty
                                        <p class="px-3 py-8 text-center text-sm text-gray-600 dark:text-gray-400">Belum ada notifikasi login.</p>
                                    @endforelse
                                </div>
                                @if ($loginNotifications->isNotEmpty())
                                    <form method="POST" action="{{ route('notifications.read') }}" class="mt-3">
                                        @csrf
                                        <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-[10px] border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-all select-none hover:bg-gray-50 hover:text-gray-800 focus-visible:ring-3 focus-visible:ring-gray-300/50 focus-visible:outline-hidden active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white">Tandai Semua Dibaca</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="relative" data-user-menu>
                        <button type="button" data-user-menu-toggle aria-haspopup="menu" aria-expanded="false" aria-controls="user-menu" aria-label="Menu pengguna"
                                class="dropdown-toggle flex items-center text-gray-700 dark:text-gray-400">
                            <span class="me-3 h-11 w-11 overflow-hidden rounded-lg">
                                <x-ui.avatar :name="auth()->user()->name" :path="auth()->user()->avatar_path" size="size-11" rounded="rounded-lg" />
                            </span>
                            <span class="me-1 block max-w-40 truncate text-sm font-medium">{{ auth()->user()->name }}</span>
                            <svg data-user-chevron class="size-5 text-gray-500 transition-transform duration-200 dark:text-gray-400" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="M4.792 7.396 10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                        <div data-user-menu-content id="user-menu" role="menu" aria-orientation="vertical" class="fixed top-0 left-0 z-50 hidden w-65 max-w-[calc(100vw-1rem)] origin-top-right flex-col gap-1 rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg outline-none dark:border-gray-800 dark:bg-coffee-card">
                            <div class="px-3 py-2">
                                <span class="block text-sm font-medium text-gray-700 dark:text-gray-400">{{ auth()->user()->name }}</span>
                                <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</span>
                            </div>
                            <div class="-mx-3 my-1.5 h-px bg-gray-100 dark:bg-gray-700"></div>
                            <a href="{{ route('profile') }}" role="menuitem" tabindex="-1" class="group/dropdown-menu-item relative flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-gray-700 outline-hidden transition-colors duration-200 select-none hover:bg-gray-100 focus-visible:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5 dark:focus-visible:bg-white/5">
                                <svg class="size-6 text-gray-500 group-hover/dropdown-menu-item:text-gray-700 dark:text-gray-400" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M17.775 19.107v-.261a4.5 4.5 0 0 0-4.5-4.5h-2.55a4.5 4.5 0 0 0-4.5 4.5v.261M21.25 12a9.25 9.25 0 1 1-18.5 0 9.25 9.25 0 0 1 18.5 0Zm-6.483-2.732a2.768 2.768 0 1 1-5.536 0 2.768 2.768 0 0 1 5.536 0Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Edit profil
                            </a>
                            <div class="-mx-3 my-1.5 h-px bg-gray-100 dark:bg-gray-700"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" role="menuitem" tabindex="-1" class="group/dropdown-menu-item relative flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-red-500 outline-hidden transition-colors duration-200 select-none hover:bg-red-50 hover:text-red-600 dark:text-red-400 dark:hover:bg-red-500/10">
                                    <svg class="size-5 text-red-500 dark:text-red-400" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <path d="M4 12h7.75M8 8l-3.998 4L8 16M9.75 4.996V4.25a1.5 1.5 0 0 1 1.5-1.5h6a1.5 1.5 0 0 1 1.5 1.5v15.5a1.5 1.5 0 0 1-1.5 1.5h-6a1.5 1.5 0 0 1-1.5-1.5V19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main id="main-content" class="mx-auto w-full max-w-screen-2xl flex-1 p-4 pb-20 md:p-6 md:pb-6">
            <x-ui.breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('dashboard')],
                {{-- yieldContent sudah ter-escape sekali, decode dulu agar tidak tampil ganda (&amp;amp;). --}}
                ['label' => \Illuminate\Support\Str::of(html_entity_decode($__env->yieldContent('title'), ENT_QUOTES))->before(' | ')->trim()->toString() ?: auth()->user()->roleLabel()],
            ]" />

            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
