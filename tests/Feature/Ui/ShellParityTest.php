<?php

use App\Models\User;

// Shell: header paritas demo, breadcrumb otomatis, sidebar mobile menutup
// setelah navigasi.

it('memakai ukuran tombol header demo', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('size-10 shrink-0 items-center justify-center rounded-[10px]')
        ->toContain('lg:size-11')
        ->toContain('data-theme-toggle')
        ->toContain('data-notification-toggle')
        ->toContain('data-user-menu-toggle')
        // Tinggi header datang dari padding demo (py-3 / xl:py-4), bukan h-16.
        ->toContain('px-3 py-3 sm:gap-4 xl:justify-normal')
        ->toContain('xl:py-4')
        ->toContain('xl:px-6')
        ->toContain('data-header-apps-toggle')
        ->toContain('data-header-apps')
        ->toContain('data-global-search-input')
        ->toContain('xl:w-107.5')
        ->not->toContain('h-16')
        // Demo tidak punya tombol X di dalam sidebar; tutup lewat klik luar.
        ->not->toContain('data-sidebar-close"');
});

it('membuka blok kanan header lewat tombol titik-tiga di layar kecil', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();
    $js = File::get(resource_path('js/app.js'));

    expect($html)->toContain('class="hidden w-full items-center justify-between gap-4 px-5 py-4 shadow-theme-md xl:flex xl:justify-end xl:px-0 xl:shadow-none"')
        ->and($js)->toContain("document.querySelector('[data-header-apps-toggle]')")
        ->and($js)->toContain("panel.classList.toggle('hidden')");
});

it('menyaring tautan sidebar dari kotak pencarian header', function () {
    $js = File::get(resource_path('js/app.js'));
    $sidebar = File::get(resource_path('views/partials/sidebar.blade.php'));

    expect($js)->toContain("document.querySelectorAll('a[data-sidebar-item][href]')")
        ->toContain('data-global-search-results')
        ->toContain('event.metaKey || event.ctrlKey')
        ->and($sidebar)->toContain('data-sidebar-label="{{ $item[\'label\'] }}"');
});

it('memosisikan dropdown header secara melayang di semua breakpoint', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();
    $js = File::get(resource_path('js/app.js'));

    // Demo memakai floating-ui: panel fixed, bukan absolute yang bisa terpotong breakpoint.
    expect($html)->toContain('class="fixed top-0 left-0 z-50 hidden w-87.5 max-w-[calc(100vw-1rem)]')
        ->toContain('class="fixed top-0 left-0 z-50 hidden w-65 max-w-[calc(100vw-1rem)]')
        ->not->toContain('absolute top-full right-0 z-50 mt-2 hidden w-87.5')
        ->and($js)->toContain('const posisikanMengambang')
        ->and($js)->toContain('window.addEventListener(peristiwa, segarkanPosisiPanel')
        ->and($js)->toContain('overflowY: terlaluTinggi');
});

it('menampilkan breadcrumb beranda dan judul halaman', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('branches.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('aria-label="Breadcrumb"')
        ->toContain('Beranda')
        ->toContain('<span class="text-sm text-gray-800 dark:text-white/90">Master Cabang</span>');
});

it('menutup sidebar mobile setelah tautan diklik dan melipat label lewat css', function () {
    $js = File::get(resource_path('js/app.js'));
    $css = File::get(resource_path('css/app.css'));

    expect($js)->toContain('a[data-sidebar-item][href]')
        ->and($js)->toContain('closeSidebar')
        ->and($js)->toContain("target.closest('[data-sidebar]')")
        ->and($js)->toContain('data-menu-group-btn')
        ->and($css)->toContain("[data-sidebar][data-collapsed='true'] .menu-item-text")
        ->and($css)->toContain('.menu-panel[data-open=\'true\']');
});

it('memetakan setiap ikon menu ke heroicons yang sama', function () {
    $peta = File::get(resource_path('views/partials/sidebar.blade.php'));
    preg_match_all("/'icon' => '([a-z-]+)'/", File::get(base_path('config/menu.php')), $cocok);

    foreach (array_unique($cocok[1]) as $ikon) {
        expect($peta)->toContain("'{$ikon}' =>");
    }

    // Heroicons outline 24px: satu path, stroke 1.5 (bukan path ganda gaya lama).
    expect($peta)->toContain('stroke-width="1.5"')
        ->and(substr_count($peta, '<path d="{{ $sidebarIcons'))->toBeGreaterThanOrEqual(3);
});

it('merender sidebar dengan rel ikon dan panel grup yang bisa dilipat', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-sidebar-backdrop')
        ->toContain('data-collapsed=')
        ->toContain('xl:translate-x-0')
        ->toContain('data-menu-group-btn')
        ->toContain('data-menu-panel')
        ->toContain('menu-group-icon');
});
it('memulihkan posisi gulir sidebar dan konten setelah kembali', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('branches.index'))->assertOk()->getContent();
    $js = File::get(resource_path('js/app.js'));

    // Konten dan sidebar bergulir di kontainer sendiri, jadi browser tidak
    // memulihkannya otomatis saat back/forward.
    expect($html)
        ->toContain('data-scroll-area')
        ->toContain('data-sidebar-nav')
        ->and($js)->toContain("document.querySelector('[data-scroll-area]')")
        ->toContain("document.querySelector('[data-sidebar-nav]')")
        ->toContain('sessionStorage')
        ->toContain('back_forward')
        ->toContain('pageshow');
});

it('mengumumkan status sidebar dan menutupnya lewat tombol escape', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();
    $js = File::get(resource_path('js/app.js'));

    expect($html)
        ->toContain('id="sidebar-nav"')
        ->toContain('aria-controls="sidebar-nav"')
        ->toContain('aria-expanded="true"')
        ->and($js)->toContain('const syncSidebarA11y')
        ->toContain("sidebarToggle?.setAttribute('aria-expanded'")
        ->toContain("sidebar.toggleAttribute('inert'")
        ->toContain("event.key !== 'Escape'");
});
