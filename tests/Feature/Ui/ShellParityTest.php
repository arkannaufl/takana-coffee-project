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
        // Demo tidak punya tombol X di dalam sidebar; tutup lewat klik luar.
        ->not->toContain('data-sidebar-close"');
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
