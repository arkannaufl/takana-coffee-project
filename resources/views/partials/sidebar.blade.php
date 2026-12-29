@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $sidebarRole = auth()->user()->role;
    $sidebarDivision = auth()->user()->division;
    $sidebarDivision = $sidebarDivision instanceof \App\Enums\Division ? $sidebarDivision->value : $sidebarDivision;
    $sidebarIcons = [
        // Ikon heroicons (outline 24) untuk judul grup menu.
        'cog-6-tooth' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 0 1 0 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 0 1 0-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        'circle-stack' => 'M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 5.625c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125',
        'cube' => 'm21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
        'grid' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
        'store' => 'M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z',
        'users' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'box' => 'm21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
        'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
        'clock' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'file' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
        'wallet' => 'M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3',
        'cart' => 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z',
        'swap' => 'M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5',
        'list' => 'M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z',
        'star' => 'M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z',
        'chart' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
    ];

    // Menu aktif bila route saat ini persis, atau (untuk halaman .index) berada
    // di bawah prefix yang sama: branches.index juga menyorot branches.show.
    $menuAktif = function (string $nama): bool {
        if (! Route::has($nama)) {
            return false;
        }

        if (request()->routeIs($nama)) {
            return true;
        }

        return Str::endsWith($nama, '.index')
            && request()->routeIs(Str::beforeLast($nama, '.').'.*');
    };

    $sidebarGroups = collect(config('menu'))
        ->map(function (array $group) use ($sidebarRole, $sidebarDivision) {
            $group['items'] = collect($group['items'])
                ->filter(function (array $item) use ($sidebarRole, $sidebarDivision) {
                    if (! in_array($sidebarRole, $item['roles'], true)) {
                        return false;
                    }

                    if ($sidebarRole === 'manager' && isset($item['divisions']) && ! in_array($sidebarDivision, $item['divisions'], true)) {
                        return false;
                    }

                    if ($sidebarRole === 'staf' && ! empty($item['menu'])) {
                        return auth()->user()->hasStaffMenu(\App\Enums\StaffMenu::from($item['menu']));
                    }

                    return true;
                })
                ->values()
                ->all();

            return $group;
        })
        ->filter(fn (array $group) => count($group['items']) > 0)
        ->values();
@endphp

@foreach ($sidebarGroups as $groupIndex => $group)
    @php
        $itemAktif = collect($group['items'])->contains(fn (array $item) => $menuAktif($item['route']));
        // Grup pertama dan grup bertanda flat tampil datar tanpa submenu.
        $datar = $groupIndex === 0 || ($group['flat'] ?? false);
        $panelId = 'menu-'.$groupIndex.'-'.preg_replace('/[^a-z0-9]+/', '-', Str::lower($group['group']));
    @endphp

    @if ($datar)
        @if ($groupIndex === 0)
        <h3 class="mb-4 text-xs leading-5 text-brand-300 uppercase">
            <span class="menu-group-title">MENU</span>
            <svg class="menu-group-icon mx-auto hidden fill-current" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M5.99915 10.2451C6.96564 10.2451 7.74915 11.0286 7.74915 11.9951V12.0051C7.74915 12.9716 6.96564 13.7551 5.99915 13.7551C5.03265 13.7551 4.24915 12.9716 4.24915 12.0051V11.9951C4.24915 11.0286 5.03265 10.2451 5.99915 10.2451ZM17.9991 10.2451C18.9656 10.2451 19.7491 11.0286 19.7491 11.9951V12.0051C19.7491 12.9716 18.9656 13.7551 17.9991 13.7551C17.0326 13.7551 16.2491 12.9716 16.2491 12.0051V11.9951C16.2491 11.0286 17.0326 10.2451 17.9991 10.2451ZM13.7491 11.9951C13.7491 11.0286 12.9656 10.2451 11.9991 10.2451C11.0326 10.2451 10.2491 11.0286 10.2491 11.9951V12.0051C10.2491 12.9716 11.0326 13.7551 11.9991 13.7551C12.9656 13.7551 13.7491 12.9716 13.7491 12.0051V11.9951Z" fill="currentColor"/>
            </svg>
        </h3>
        @endif
        <ul class="mb-1 flex flex-col gap-1">
            @foreach ($group['items'] as $item)
                @php($aktif = $menuAktif($item['route']))
                <li>
                    @if (Route::has($item['route']))
                        <a href="{{ route($item['route']) }}"
                           data-sidebar-item
                           data-sidebar-label="{{ $item['label'] }}"
                           title="{{ $item['label'] }}"
                           @if ($aktif) aria-current="page" @endif
                           @class(['group menu-item', 'menu-item-active' => $aktif, 'menu-item-inactive' => ! $aktif])>
                            <svg class="size-6 shrink-0 {{ $aktif ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="{{ $sidebarIcons[$item['icon']] ?? $sidebarIcons['grid'] }}" />
                            </svg>
                            <span class="menu-item-text">{{ $item['label'] }}</span>
                        </a>
                    @else
                        <span data-sidebar-item aria-disabled="true" title="Segera hadir"
                              class="group menu-item cursor-not-allowed text-brand-300 opacity-60">
                            <svg class="size-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="{{ $sidebarIcons[$item['icon']] ?? $sidebarIcons['grid'] }}" />
                            </svg>
                            <span class="menu-item-text flex flex-col">
                                <span class="whitespace-nowrap">{{ $item['label'] }}</span>
                                <span class="mt-1 w-fit rounded-full bg-brand-500/20 px-2 py-0.5 text-xs leading-4 font-semibold text-brand-200">Segera hadir</span>
                            </span>
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <ul class="mb-1 flex flex-col gap-1">
            <li>
                <button type="button"
                        data-menu-group-btn
                        aria-controls="{{ $panelId }}"
                        aria-expanded="{{ $itemAktif ? 'true' : 'false' }}"
                        aria-label="{{ $group['group'] }}"
                        @class(['group menu-item w-full text-left', 'menu-item-active' => $itemAktif, 'menu-item-inactive' => ! $itemAktif])>
                    <svg class="size-6 shrink-0 {{ $itemAktif ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="{{ $sidebarIcons[$group['icon'] ?? $group['items'][0]['icon']] ?? $sidebarIcons['grid'] }}" />
                    </svg>
                    <span class="menu-item-text">{{ $group['group'] }}</span>
                    <svg @class(['menu-item-arrow size-5', 'menu-item-arrow-active' => $itemAktif, 'menu-item-arrow-inactive' => ! $itemAktif])
                         viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M4.79175 7.39584 10.0001 12.6042 15.2084 7.39585" stroke="currentColor"
                              stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <div id="{{ $panelId }}" class="menu-panel" data-menu-panel data-open="{{ $itemAktif ? 'true' : 'false' }}">
                    <div class="pt-2">
                        <ul class="menu-dropdown flex flex-col gap-1 pl-9">
                            @foreach ($group['items'] as $item)
                                @php($aktif = $menuAktif($item['route']))
                                <li>
                                    @if (Route::has($item['route']))
                                        <a href="{{ route($item['route']) }}"
                                           data-sidebar-item
                                           data-sidebar-label="{{ $item['label'] }}"
                                           title="{{ $item['label'] }}"
                                           @if ($aktif) aria-current="page" @endif
                                           @class(['group menu-dropdown-item', 'menu-dropdown-item-active' => $aktif, 'menu-dropdown-item-inactive' => ! $aktif])>
                                            {{ $item['label'] }}
                                        </a>
                                    @else
                                        <span data-sidebar-item aria-disabled="true" title="Segera hadir"
                                              class="group menu-dropdown-item cursor-not-allowed text-brand-300 opacity-60">
                                            {{ $item['label'] }}
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </li>
        </ul>
    @endif
@endforeach
