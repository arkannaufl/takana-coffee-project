@php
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
    ];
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

                    if ($sidebarRole === 'staf') {
                        if (empty($item['menu'])) {
                            return false;
                        }

                        return auth()->user()->hasStaffMenu(\App\Enums\StaffMenu::from($item['menu']));
                    }

                    return true;
                })
                ->values()
                ->all();

            return $group;
        })
        ->filter(fn (array $group) => count($group['items']) > 0);
@endphp

@foreach ($sidebarGroups as $group)
    <p data-sidebar-label class="mt-4 mb-2 text-xs leading-5 text-brand-300 uppercase">{{ $group['group'] }}</p>
    @foreach ($group['items'] as $item)
        @php($hasRoute = \Illuminate\Support\Facades\Route::has($item['route']))
        @php($active = $hasRoute && request()->routeIs($item['route']))
        @if ($hasRoute)
            <a href="{{ route($item['route']) }}"
               data-sidebar-item
               @if ($active) aria-current="page" @endif
               class="group mb-1 flex h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ $active ? 'bg-brand-300 text-brand-950' : 'text-brand-100 hover:bg-white/10 hover:text-white' }}">
                <svg class="size-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="{{ $sidebarIcons[$item['icon']] ?? $sidebarIcons['grid'] }}"/>
                </svg>
                <span data-sidebar-label>{{ $item['label'] }}</span>
            </a>
        @else
            <span data-sidebar-item
                  aria-disabled="true"
                  title="Segera hadir"
                  class="mb-1 flex h-11 cursor-not-allowed items-center gap-3 rounded-lg px-3 text-sm font-medium text-brand-300/70">
                <svg class="size-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="{{ $sidebarIcons[$item['icon']] ?? $sidebarIcons['grid'] }}"/>
                </svg>
                <span data-sidebar-label>{{ $item['label'] }}</span>
            </span>
        @endif
    @endforeach
@endforeach