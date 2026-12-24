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
        ->toContain('data-sidebar-close');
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
        ->and($js)->toContain('data-menu-group-btn')
        ->and($css)->toContain("[data-sidebar][data-collapsed='true'] .menu-item-text")
        ->and($css)->toContain('.menu-panel[data-open=\'true\']');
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
