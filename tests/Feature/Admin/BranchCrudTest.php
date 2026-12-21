<?php

use App\Models\Branch;
use App\Models\User;

test('admin bisa membuat cabang', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/branches', [
        'name' => 'Rawamangun Utama',
        'address' => 'Jl. Ahmad Yani 1',
        'latitude' => -6.1930,
        'longitude' => 106.8800,
        'radius_m' => 150,
        'is_active' => true,
    ])->assertRedirect('/admin/branches');

    expect(Branch::where('name', 'Rawamangun Utama')->exists())->toBeTrue();
});

test('validasi menolak nama ganda', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Branch::factory()->create(['name' => 'Rawamangun Utama']);

    $this->actingAs($admin)->post('/admin/branches', [
        'name' => 'Rawamangun Utama',
        'latitude' => -6.1930,
        'longitude' => 106.8800,
        'radius_m' => 150,
    ])->assertSessionHasErrors('name');
});

test('cabang yang masih punya staf tidak bisa dihapus', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $branch = Branch::factory()->create();
    User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);

    $this->actingAs($admin)->delete("/admin/branches/{$branch->id}")
        ->assertSessionHasErrors(['branch' => 'Cabang masih punya karyawan aktif.']);

    expect(Branch::find($branch->id))->not->toBeNull();
});

test('manager tidak bisa menghapus cabang', function () {
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $branch = Branch::factory()->create();

    $this->actingAs($manager)->delete("/admin/branches/{$branch->id}")->assertForbidden();
});
