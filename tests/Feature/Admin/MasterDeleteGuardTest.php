<?php

use App\Models\Branch;
use App\Models\User;

test('cabang yang masih punya staf tidak bisa dihapus dan pesannya jelas', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $branch = Branch::factory()->create();
    User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);

    $this->actingAs($admin)
        ->from(route('branches.index'))
        ->delete(route('branches.destroy', $branch))
        ->assertRedirect(route('branches.index'))
        ->assertSessionHasErrors(['branch' => 'Cabang masih punya karyawan aktif.']);

    expect(Branch::find($branch->id))->not->toBeNull();
});

test('admin tidak bisa menghapus akunnya sendiri', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->delete(route('users.destroy', $admin))
        ->assertRedirect(route('users.index'))
        ->assertSessionHasErrors(['user' => 'Anda tidak dapat menghapus akun sendiri.']);

    expect(User::find($admin->id))->not->toBeNull();
});

test('admin tetap bisa menghapus akun manager lain', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);

    $this->actingAs($admin)
        ->delete(route('users.destroy', $manager))
        ->assertRedirect(route('users.index'));

    expect(User::find($manager->id))->toBeNull();
});

test('cabang tanpa staf tetap bisa dihapus', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $branch = Branch::factory()->create();

    $this->actingAs($admin)
        ->delete(route('branches.destroy', $branch))
        ->assertRedirect(route('branches.index'));

    expect(Branch::find($branch->id))->toBeNull();
});

test('P5: cabang dengan riwayat stok tidak boleh dihapus', function () {
    // P5: tambahkan pengecekan StockMovement::where('branch_id', $branch->id)->exists()
    // di BranchController::destroy sebelum $branch->delete().
    $this->markTestSkipped('Menunggu modul stok (P5): guard StockMovement belum ada.');
});
