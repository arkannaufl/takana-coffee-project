<?php

use App\Models\Branch;
use App\Models\User;

test('admin membuat akun manager dengan divisi', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/users', [
        'name' => 'Manager Baru',
        'email' => 'mgr.baru@takana.test',
        'phone' => '081200000099',
        'password' => 'password123',
        'role' => 'manager',
        'division' => 'purchasing',
    ])->assertRedirect('/admin/users');

    $manager = User::where('email', 'mgr.baru@takana.test')->first();
    expect($manager->role)->toBe('manager')
        ->and($manager->division)->toBe('purchasing')
        ->and($manager->branch_id)->toBeNull();
});

test('manager ops membuat staf dengan cabang dan checklist menu', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $branch = Branch::factory()->create();

    $this->actingAs($ops)->post('/admin/users', [
        'name' => 'Staf Baru',
        'email' => 'staf.baru@takana.test',
        'phone' => '081200000098',
        'password' => 'password123',
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_leader' => true,
        'staff_menus' => ['pemakaian_stok', 'penilaian_karyawan'],
    ])->assertRedirect('/admin/users');

    $staf = User::where('email', 'staf.baru@takana.test')->first();
    expect($staf->branch_id)->toBe($branch->id)
        ->and($staf->is_leader)->toBeTrue()
        ->and($staf->staff_menus)->toContain('penilaian_karyawan');
});

test('staf tanpa cabang ditolak validasi', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($ops)->post('/admin/users', [
        'name' => 'Staf Tanpa Cabang', 'email' => 's@takana.test', 'phone' => '0812',
        'password' => 'password123', 'role' => 'staf',
    ])->assertSessionHasErrors('branch_id');
});

test('admin tidak bisa membuat akun staf', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/users', [
        'name' => 'X', 'email' => 'x@takana.test', 'phone' => '0812', 'password' => 'password123',
        'role' => 'staf', 'branch_id' => Branch::factory()->create()->id,
    ])->assertForbidden();
});

test('menu staf dengan nilai tak dikenal ditolak', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($ops)->post('/admin/users', [
        'name' => 'Y', 'email' => 'y@takana.test', 'phone' => '0812', 'password' => 'password123',
        'role' => 'staf', 'branch_id' => Branch::factory()->create()->id,
        'staff_menus' => ['hapus_semua'],
    ])->assertSessionHasErrors('staff_menus.0');

    expect(User::where('email', 'y@takana.test')->exists())->toBeFalse();
});

test('mengedit pengguna tanpa mengubah email tidak ditolak unique', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);

    $this->actingAs($admin)->put("/admin/users/{$manager->id}", [
        'name' => 'Nama Baru', 'email' => $manager->email, 'phone' => '0812111',
        'role' => 'manager', 'division' => 'keuangan', 'is_active' => true,
    ])->assertRedirect('/admin/users');

    expect($manager->fresh()->name)->toBe('Nama Baru');
});
