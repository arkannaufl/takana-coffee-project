<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Takana Coffee')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        document.documentElement.classList.toggle(
            'dark',
            JSON.parse(localStorage.getItem('darkMode') ?? 'false') === true,
        );
    </script>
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
    <div data-sidebar-backdrop class="fixed inset-0 z-40 hidden bg-gray-900/50 backdrop-blur-sm lg:hidden"></div>
    <aside data-sidebar class="fixed inset-y-0 left-0 z-50 hidden h-screen w-80 shrink-0 flex-col border-r border-brand-900 bg-brand-800 px-5 transition-[width,transform] duration-300 lg:static lg:flex">
        <div data-sidebar-brand class="sidebar-header flex h-20 items-center justify-start gap-2">
            <img src="{{ asset('images/logo/takana_logo.png') }}" alt="" class="size-8 rounded-md bg-white object-contain p-0.5">
            <span data-sidebar-label class="text-lg font-semibold tracking-tight text-white">Takana Coffee</span>
        </div>

        <nav class="no-scrollbar flex-1 overflow-y-auto" aria-label="Navigasi utama">
            <p data-sidebar-label class="mb-4 text-xs leading-5 text-brand-300 uppercase">Menu</p>
            @if (auth()->user()->role === 'admin')
                <a href="{{ route('admin.dashboard') }}"
                   data-sidebar-item class="group flex h-11 items-center gap-3 rounded-lg bg-brand-300 px-3 text-sm font-medium text-brand-950">
                    <svg class="size-6 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M5.5 3.25C4.257 3.25 3.25 4.257 3.25 5.5V9c0 1.243 1.007 2.25 2.25 2.25H9c1.243 0 2.25-1.007 2.25-2.25V5.5C11.25 4.257 10.243 3.25 9 3.25H5.5Zm-.75 2.25c0-.414.336-.75.75-.75H9c.414 0 .75.336.75.75V9A.75.75 0 0 1 9 9.75H5.5a.75.75 0 0 1-.75-.75V5.5ZM5.5 12.75C4.257 12.75 3.25 13.757 3.25 15v3.5c0 1.243 1.007 2.25 2.25 2.25H9c1.243 0 2.25-1.007 2.25-2.25V15c0-1.243-1.007-2.25-2.25-2.25H5.5Zm-.75 2.25c0-.414.336-.75.75-.75H9c.414 0 .75.336.75.75v3.5a.75.75 0 0 1-.75.75H5.5a.75.75 0 0 1-.75-.75V15Zm8-9.5c0-1.243 1.007-2.25 2.25-2.25H18.5c1.243 0 2.25 1.007 2.25 2.25V9c0 1.243-1.007 2.25-2.25 2.25H15c-1.243 0-2.25-1.007-2.25-2.25V5.5ZM15 4.75c-.414 0-.75.336-.75.75V9c0 .414.336.75.75.75h3.5A.75.75 0 0 0 19.25 9V5.5a.75.75 0 0 0-.75-.75H15Zm0 8C13.757 12.75 12.75 13.757 12.75 15v3.5c0 1.243 1.007 2.25 2.25 2.25h3.5c1.243 0 2.25-1.007 2.25-2.25V15c0-1.243-1.007-2.25-2.25-2.25H15Zm-.75 2.25c0-.414.336-.75.75-.75h3.5c.414 0 .75.336.75.75v3.5a.75.75 0 0 1-.75.75H15a.75.75 0 0 1-.75-.75V15Z" fill="currentColor"/>
                    </svg>
                    <span data-sidebar-label>Dashboard</span>
                </a>
            @endif
        </nav>
    </aside>

    <div class="relative flex min-w-0 flex-1 flex-col overflow-y-auto">
        <header class="sticky top-0 z-40 flex h-16 shrink-0 items-center border-b border-coffee-200 bg-coffee-50 px-3 sm:px-6 xl:px-8 dark:border-gray-800 dark:bg-coffee-card">
            <button type="button" data-sidebar-toggle class="group/button mr-3 inline-flex size-11 shrink-0 items-center justify-center rounded-[10px] border border-gray-300 bg-transparent text-gray-500 shadow-theme-xs transition-all select-none hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-white" aria-label="Buka atau tutup menu samping">
                <svg data-sidebar-menu-icon class="size-4 rtl:-scale-x-100" viewBox="0 0 16 12" fill="none" aria-hidden="true">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M.583 1A.75.75 0 0 1 1.333.25h13.334a.75.75 0 0 1 0 1.5H1.333A.75.75 0 0 1 .583 1Zm0 10a.75.75 0 0 1 .75-.75h13.334a.75.75 0 0 1 0 1.5H1.333a.75.75 0 0 1-.75-.75Zm.75-5.75A.75.75 0 0 0 .583 6c0 .414.336.75.75.75H8A.75.75 0 0 0 8 5.25H1.333Z" fill="currentColor"/>
                </svg>
                <svg data-sidebar-close-icon class="hidden size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M18 6 6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>

            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-brand-800 xl:hidden dark:text-brand-50">
                <img src="{{ asset('images/logo/takana_logo.png') }}" alt="" class="size-8 rounded-md bg-white object-contain p-0.5">
                <span class="font-semibold">Takana Coffee</span>
            </a>

            <div class="ml-auto flex items-center gap-3 2xsm:gap-4">
                <button type="button" data-theme-toggle aria-label="Ubah tema"
                        class="group/button relative inline-flex size-11 shrink-0 items-center justify-center rounded-[10px] border border-gray-300 bg-transparent text-gray-700 shadow-theme-xs transition-all select-none hover:bg-gray-50 hover:text-gray-800 focus-visible:ring-3 focus-visible:ring-gray-300/50 focus-visible:outline-hidden active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white">
                    <svg data-theme-sun class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/>
                    </svg>
                    <svg data-theme-moon class="hidden size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/>
                    </svg>
                </button>

                <div class="relative" data-notification>
                    <button type="button" data-notification-toggle aria-label="Buka pemberitahuan"
                            class="relative inline-flex size-11 shrink-0 items-center justify-center rounded-[10px] border border-gray-300 bg-transparent text-gray-700 shadow-theme-xs transition-all select-none hover:bg-gray-50 hover:text-gray-800 focus-visible:ring-3 focus-visible:ring-gray-300/50 focus-visible:outline-hidden active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white">
                        @if ($unreadLoginNotifications > 0)
                            <span class="absolute -right-1 -top-0.5 flex size-2">
                                <span class="absolute inline-flex size-full animate-ping rounded-full bg-orange-400 opacity-75"></span>
                                <span class="relative size-2 rounded-full bg-orange-400"></span>
                            </span>
                        @endif
                        <svg class="size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M9.861 1.876v1.25m0 0a5.625 5.625 0 0 1 5.625 5.625v6.041H4.236V8.751a5.625 5.625 0 0 1 5.625-5.625Zm-1.25 14.166h2.5m-7.917-2.5h13.334" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>  
                    </button>
                    <div data-notification-menu class="absolute top-full right-0 mt-2 hidden w-90 max-w-[calc(100vw-1rem)] origin-top-right flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg dark:border-gray-800 dark:bg-coffee-card">
                        <div class="flex items-center justify-between pb-3">
                            <h2 class="text-title-sm font-semibold text-gray-800 dark:text-gray-200">Pemberitahuan</h2>
                            <button type="button" data-notification-toggle aria-label="Tutup pemberitahuan" class="inline-flex size-8 items-center justify-center rounded-lg text-gray-700 transition-colors hover:bg-gray-50 hover:text-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="h-px bg-gray-100 dark:bg-gray-700"></div>
                        <div class="custom-scrollbar flex max-h-96 flex-col overflow-y-auto pe-2">
                            @forelse ($loginNotifications as $loginNotification)
                                @php($notificationUser = $loginNotification->user)
                                <a href="javascript:void(0)" class="flex items-start gap-3 rounded-lg p-3 transition-colors {{ is_null($loginNotification->read_at) ? 'bg-brand-50/70 dark:bg-white/5' : '' }} hover:bg-gray-100 dark:hover:bg-white/5">
                                    <div class="relative flex size-10 shrink-0">
                                        <x-ui.avatar :name="$notificationUser?->name ?: 'User'" :path="$notificationUser?->avatar_path" size="size-10" />
                                        @if (is_null($loginNotification->read_at))
                                            <span class="absolute right-0 top-0 size-2.5 rounded-full bg-green-500 ring-2 ring-white dark:ring-black"></span>
                                        @endif
                                    </div>
                                    <span class="block min-w-0 flex-1 text-start">
                                        <span class="block text-sm leading-5 text-gray-500 dark:text-gray-400">
                                            <span class="font-medium text-gray-800 dark:text-white/90">{{ $notificationUser?->name ?: 'Pengguna' }}</span>
                                            berhasil login sebagai
                                            <span class="font-medium text-gray-800 dark:text-white/90">{{ $notificationUser?->roleLabel() }}</span>
                                        </span>
                                        <span class="mt-1 flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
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
                                <p class="px-3 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada notifikasi login.</p>
                            @endforelse
                        </div>
                        @if ($loginNotifications->isNotEmpty())
                            <form method="POST" action="{{ route('notifications.read') }}" class="mt-3">
                                @csrf
                                <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-[10px] border border-gray-300 bg-transparent px-4 text-sm font-medium text-gray-700 shadow-theme-xs transition-all hover:bg-gray-50 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50">Tandai Semua Dibaca</button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="relative" data-user-menu>
                    <button type="button" data-user-menu-toggle aria-haspopup="menu" aria-expanded="false"
                            class="flex items-center text-gray-700 dark:text-gray-300">
                        <span class="h-11 w-11 overflow-hidden rounded-full">
                            <x-ui.avatar :name="auth()->user()->name" :path="auth()->user()->avatar_path" size="size-11" />
                        </span>
                        <span class="mx-2 hidden min-w-0 text-start sm:block">
                            <span class="block truncate text-sm font-medium">{{ auth()->user()->name }}</span>
                            <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->roleLabel() }}</span>
                        </span>
                        <svg class="size-5 text-gray-500 dark:text-gray-400" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="m4.792 7.396 5.208 5.208 5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <div data-user-menu-content role="menu" class="absolute top-full right-0 mt-2 hidden w-65 origin-top-right flex-col gap-1 rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg outline-none dark:border-gray-800 dark:bg-coffee-card">
                        <div class="px-3 py-2">
                            <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ auth()->user()->name }}</span>
                            <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</span>
                        </div>
                        <div class="-mx-3 my-1.5 h-px bg-gray-100 dark:bg-gray-700"></div>
                        <a href="{{ route('profile') }}" role="menuitem" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5">
                            <svg class="size-6 text-gray-500 dark:text-gray-400" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M17.775 19.107v-.261a4.5 4.5 0 0 0-4.5-4.5h-2.55a4.5 4.5 0 0 0-4.5 4.5v.261M21.25 12a9.25 9.25 0 1 1-18.5 0 9.25 9.25 0 0 1 18.5 0Zm-6.483-2.732a2.768 2.768 0 1 1-5.536 0 2.768 2.768 0 0 1 5.536 0Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            Edit profil
                        </a>
                        <div class="-mx-3 my-1.5 h-px bg-gray-100 dark:bg-gray-700"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" role="menuitem" class="flex w-full items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium text-red-500 transition-colors hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M4 12h7.75M8 8l-3.998 4L8 16M9.75 4.996V4.25a1.5 1.5 0 0 1 1.5-1.5h6a1.5 1.5 0 0 1 1.5 1.5v15.5a1.5 1.5 0 0 1-1.5 1.5h-6a1.5 1.5 0 0 1-1.5-1.5V19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="main-content" class="mx-auto w-full max-w-screen-2xl flex-1 p-4 pb-20 md:p-6 md:pb-6">
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
