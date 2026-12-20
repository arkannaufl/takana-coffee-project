<?php

use App\Enums\Role;
use App\Enums\StaffMenu;

test('setiap role menunjuk ke route dashboard-nya', function () {
    expect(Role::Admin->dashboardRoute())->toBe('admin.dashboard')
        ->and(Role::Manager->dashboardRoute())->toBe('manager.dashboard')
        ->and(Role::Staf->dashboardRoute())->toBe('staff.dashboard')
        ->and(Role::AdminCompro->dashboardRoute())->toBe('compro.dashboard');
});

test('menu staf punya label bahasa indonesia', function () {
    expect(StaffMenu::PemakaianStok->label())->toBe('Pemakaian Stok');
});
