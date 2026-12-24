@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $sidebarRole = auth()->user()->role;
    $sidebarDivision = auth()->user()->division;
    $sidebarDivision = $sidebarDivision instanceof \App\Enums\Division ? $sidebarDivision->value : $sidebarDivision;
    $sidebarIcons = [
        'grid' => 'M5.5 3.25C4.257 3.25 3.25 4.257 3.25 5.5V9c0 1.243 1.007 2.25 2.25 2.25H9c1.243 0 2.25-1.007 2.25-2.25V5.5C11.25 4.257 10.243 3.25 9 3.25H5.5Zm8 0c-1.243 0-2.25 1.007-2.25 2.25V9c0 1.243 1.007 2.25 2.25 2.25h3.5c1.243 0 2.25-1.007 2.25-2.25V5.5c0-1.243-1.007-2.25-2.25-2.25H13.5Zm-8 8.5c-1.243 0-2.25 1.007-2.25 2.25v3.5c0 1.243 1.007 2.25 2.25 2.25H9c1.243 0 2.25-1.007 2.25-2.25V15c0-1.243-1.007-2.25-2.25-2.25H5.5Zm8 0c-1.243 0-2.25 1.007-2.25 2.25v3.5c0 1.243 1.007 2.25 2.25 2.25h3.5c1.243 0 2.25-1.007 2.25-2.25V15c0-1.243-1.007-2.25-2.25-2.25H13.5Z',
        'store' => 'M4 9h16M5.5 9V19a1 1 0 0 0 1 1H9v-6h6v6h2.5a1 1 0 0 0 1-1V9M4.5 9 6 4h12l1.5 5M9.5 4l-.75 5M14.5 4l.75 5',
        'users' => 'M16 19v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V19M9.5 9.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM17 13.5a3.5 3.5 0 0 0 0-7M21 19v-1.5a4 4 0 0 0-3-3.87',
        'box' => 'M21 8 12 3 3 8m18 0-9 5m9-5v8l-9 5m0-8L3 8m9 5v8M3 8v8l9 5',
        'calendar' => 'M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z',
        'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13v5l3 2',
        'file' => 'M7 3h7l4 4v14a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Zm7 0v5h5M9 13h6M9 17h6',
        'wallet' => 'M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Zm0 3h18M16.5 15.5h1.5',
        'cart' => 'M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h8.2a1 1 0 0 0 1-.76L20 8H6M9.5 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z',
        'swap' => 'M4 8h13m0 0-3-3m3 3-3 3M20 16H7m0 0 3-3m-3 3 3 3',
        'list' => 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
        'star' => 'm12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.4l6.1-.9L12 3Z',
        'chart' => 'M4 20h16M7 20V10m5 10V4m5 16v-7',
    ];

    // Menu aktif bila route saat ini persis, atau (untuk halaman .index) berada
    // di bawah prefix yang sama: branches.index juga menyorot branches.edit.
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
        // Grup pertama tampil datar seperti demo; sisanya jadi butir yang bisa dilipat.
        $datar = $groupIndex === 0;
        $panelId = 'menu-'.$groupIndex.'-'.preg_replace('/[^a-z0-9]+/', '-', Str::lower($group['group']));
    @endphp

    @if ($datar)
        <h3 class="mt-4 mb-4 text-xs leading-5 text-brand-300 uppercase">
            <span class="menu-group-title">MENU</span>
            <svg class="menu-group-icon mx-auto hidden fill-current" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M5.99915 10.2451C6.96564 10.2451 7.74915 11.0286 7.74915 11.9951V12.0051C7.74915 12.9716 6.96564 13.7551 5.99915 13.7551C5.03265 13.7551 4.24915 12.9716 4.24915 12.0051V11.9951C4.24915 11.0286 5.03265 10.2451 5.99915 10.2451ZM17.9991 10.2451C18.9656 10.2451 19.7491 11.0286 19.7491 11.9951V12.0051C19.7491 12.9716 18.9656 13.7551 17.9991 13.7551C17.0326 13.7551 16.2491 12.9716 16.2491 12.0051V11.9951C16.2491 11.0286 17.0326 10.2451 17.9991 10.2451ZM13.7491 11.9951C13.7491 11.0286 12.9656 10.2451 11.9991 10.2451C11.0326 10.2451 10.2491 11.0286 10.2491 11.9951V12.0051C10.2491 12.9716 11.0326 13.7551 11.9991 13.7551C12.9656 13.7551 13.7491 12.9716 13.7491 12.0051V11.9951Z" fill="currentColor"/>
            </svg>
        </h3>
        <ul class="mb-6 flex flex-col gap-1">
            @foreach ($group['items'] as $item)
                @php($aktif = $menuAktif($item['route']))
                <li>
                    @if (Route::has($item['route']))
                        <a href="{{ route($item['route']) }}"
                           data-sidebar-item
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
        <ul class="mb-6 flex flex-col gap-1">
            <li>
                <button type="button"
                        data-menu-group-btn
                        data-has-active="{{ $itemAktif ? 'true' : 'false' }}"
                        aria-controls="{{ $panelId }}"
                        aria-expanded="{{ $itemAktif ? 'true' : 'false' }}"
                        aria-label="{{ $group['group'] }}"
                        @class(['group menu-item w-full text-left', 'menu-item-active' => $itemAktif, 'menu-item-inactive' => ! $itemAktif])>
                    <svg class="size-6 shrink-0 {{ $itemAktif ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="{{ $sidebarIcons[$group['items'][0]['icon']] ?? $sidebarIcons['grid'] }}" />
                    </svg>
                    <span class="menu-item-text">{{ $group['group'] }}</span>
                    <svg @class(['menu-item-arrow size-5', 'menu-item-arrow-active' => $itemAktif, 'menu-item-arrow-inactive' => ! $itemAktif])
                         viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M4.79175 7.39584 10.0001 12.6042 15.2084 7.39585" stroke="currentColor"
                              stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <div id="{{ $panelId }}" class="menu-panel" data-menu-panel data-open="{{ $itemAktif ? 'true' : 'false' }}">
                    <div>
                        <ul class="menu-dropdown mt-2 flex flex-col gap-1 pl-9">
                            @foreach ($group['items'] as $item)
                                @php($aktif = $menuAktif($item['route']))
                                <li>
                                    @if (Route::has($item['route']))
                                        <a href="{{ route($item['route']) }}"
                                           data-sidebar-item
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
