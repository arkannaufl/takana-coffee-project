<?php

use App\Models\User;

// Sidebar memakai utility demo (menu-item*, menu-dropdown*) dan menyorot
// menu aktif sendiri; grup yang berisi menu aktif otomatis terbuka.

function kelasTautan(string $html, string $url): string
{
    if (! preg_match('/<a[^>]*href="'.preg_quote($url, '/').'"[^>]*>/', $html, $cocok)) {
        return '';
    }

    preg_match('/class="([^"]*)"/', $cocok[0], $kelas);

    return $kelas[1] ?? '';
}

it('menyorot menu datar yang sedang dibuka', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

    expect(kelasTautan($html, route('admin.dashboard')))
        ->toContain('menu-item')
        ->toContain('menu-item-active');

    // Grup lain tidak aktif.
    expect(kelasTautan($html, route('branches.index')))->toContain('menu-dropdown-item-inactive');
});

it('membuka grup yang berisi menu aktif', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('branches.index'))->assertOk()->getContent();

    expect($html)->toContain('Master Data')
        ->and($html)->toContain('aria-expanded="true"')
        ->and($html)->toContain('data-open="true"')
        ->and(kelasTautan($html, route('branches.index')))->toContain('menu-dropdown-item-active');
});

it('memakai menu-dropdown-item untuk menu di dalam grup', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('branches.index'))->getContent();

    expect(kelasTautan($html, route('branches.index')))->toContain('menu-dropdown-item')
        ->and($html)->toContain('menu-dropdown')
        ->and($html)->toContain('menu-item-arrow');
});

it('hanya menampilkan menu milik staf', function () {
    $staf = User::factory()->create(['role' => 'staf']);

    $html = $this->actingAs($staf)->get(route('staff.dashboard'))->getContent();

    expect($html)->toContain(route('attendance.index'))
        ->and($html)->toContain(route('leaves.index'))
        ->and($html)->not->toContain(route('branches.index'))
        ->and($html)->not->toContain('Transaksi Kas');
});

it('menyorot antrean cuti untuk manager operasional', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $html = $this->actingAs($ops)->get(route('leaves.approvals'))->assertOk()->getContent();

    expect(kelasTautan($html, route('leaves.approvals')))
        ->toContain('menu-dropdown-item-active')
        ->and($html)->toContain('Persetujuan Cuti')
        ->and($html)->toContain('data-open="true"');
});

it('memakai ikon nonaktif pada menu yang tidak sedang dibuka', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('admin.dashboard'))->getContent();

    expect($html)->toContain('menu-item-icon-inactive')
        ->and($html)->toContain('menu-item-icon-active');
});
