<?php

use App\Enums\Division;
use App\Enums\StaffMenu;
use App\Models\Branch;
use App\Models\User;

test('staf terhubung ke cabang, manager tidak', function () {
    $branch = Branch::factory()->create();
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => null]);

    expect($staf->branch->id)->toBe($branch->id)
        ->and($manager->branch)->toBeNull()
        ->and($manager->isManagerOf(Division::Operasional))->toBeTrue();
});

test('menu staf tersimpan sebagai array', function () {
    $staf = User::factory()->create([
        'role' => 'staf',
        'staff_menus' => [StaffMenu::PemakaianStok->value, StaffMenu::TukarShift->value],
    ]);

    expect($staf->fresh()->hasStaffMenu(StaffMenu::PemakaianStok))->toBeTrue()
        ->and($staf->fresh()->hasStaffMenu(StaffMenu::PenilaianKaryawan))->toBeFalse();
});

test('isBranchStaff hanya true untuk staf dengan cabang', function () {
    $branch = Branch::factory()->create();
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);
    $stafTanpaCabang = User::factory()->create(['role' => 'staf', 'branch_id' => null]);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $branch->id]);

    expect($staf->isBranchStaff())->toBeTrue()
        ->and($stafTanpaCabang->isBranchStaff())->toBeFalse()
        ->and($manager->isBranchStaff())->toBeFalse();
});
