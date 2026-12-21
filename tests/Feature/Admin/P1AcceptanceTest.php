<?php

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Item;
use App\Models\User;

test('alur penuh admin: cabang, manager purchasing, lalu barang', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post(route('branches.store'), [
        'name' => 'Cabang E2E',
        'address' => 'Jl. E2E No. 1',
        'latitude' => -6.2,
        'longitude' => 106.88,
        'radius_m' => 150,
        'is_active' => '1',
    ])->assertRedirect(route('branches.index'));

    $branch = Branch::where('name', 'Cabang E2E')->sole();

    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Manager Purchasing E2E',
        'email' => 'purchasing.e2e@takana.test',
        'password' => 'password',
        'phone' => '081200000099',
        'role' => 'manager',
        'division' => 'purchasing',
        'employee_id' => 'MGR-E2E',
        'is_active' => '1',
    ])->assertRedirect(route('users.index'));

    $manager = User::where('email', 'purchasing.e2e@takana.test')->sole();
    expect($manager->division)->toBe('purchasing')
        ->and($manager->branch_id)->toBeNull();

    $this->actingAs($admin)->post(route('items.store'), [
        'name' => 'Barang E2E',
        'unit' => 'kg',
        'package_qty' => 12,
        'package_price' => 120000,
        'min_stock' => 5,
        'is_active' => '1',
    ])->assertRedirect(route('items.index'));

    expect((float) Item::where('name', 'Barang E2E')->sole()->unit_price)->toBe(10000.0);
});

test('alur penuh manager ops: staf baru hanya melihat menu yang dicentang', function () {
    $branch = Branch::factory()->create();
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($ops)->post(route('users.store'), [
        'name' => 'Staf E2E',
        'email' => 'staf.e2e@takana.test',
        'password' => 'password',
        'phone' => '081200000098',
        'role' => 'staf',
        'branch_id' => $branch->id,
        'employee_id' => 'STF-E2E',
        'is_leader' => '1',
        'is_active' => '1',
        'staff_menus' => ['pemakaian_stok', 'penilaian_karyawan'],
    ])->assertRedirect(route('users.index'));

    $staf = User::where('email', 'staf.e2e@takana.test')->sole();

    $this->actingAs($staf)->get(route('staff.dashboard'))
        ->assertOk()
        ->assertSee('Pemakaian Stok')
        ->assertSee('Penilaian Karyawan')
        ->assertDontSee('Pengajuan Pembelian')
        ->assertDontSee('Tukar Shift')
        ->assertDontSee('Log Aktivitas');
});

test('alur end-to-end meninggalkan jejak log aktivitas', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post(route('branches.store'), [
        'name' => 'Cabang Log',
        'latitude' => -6.2,
        'longitude' => 106.88,
        'radius_m' => 150,
        'is_active' => '1',
    ]);

    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Manager Log',
        'email' => 'manager.log@takana.test',
        'password' => 'password',
        'phone' => '081200000097',
        'role' => 'manager',
        'division' => 'keuangan',
        'is_active' => '1',
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('items.store'), [
        'name' => 'Barang Log',
        'unit' => 'kg',
        'package_qty' => 1,
        'package_price' => 50000,
        'min_stock' => 1,
        'is_active' => '1',
    ]);

    $managerLog = User::where('email', 'manager.log@takana.test')->sole();

    $branchLog = ActivityLog::where('action', 'create')->where('subject_type', Branch::class)->sole();
    $managerActivity = ActivityLog::where('action', 'create')
        ->where('subject_type', User::class)
        ->where('subject_id', $managerLog->id)
        ->sole();
    $itemLog = ActivityLog::where('action', 'create')->where('subject_type', Item::class)->sole();

    expect($branchLog->new_values)->toHaveKey('name')
        ->and($managerActivity->new_values['email'])->toBe('manager.log@takana.test')
        ->and($itemLog->new_values)->not->toHaveKey('password');
});
