<?php

use App\Models\Branch;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menghapus banyak barang sekaligus dari checkbox tabel', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $a = Item::factory()->create(['name' => 'Barang Bulk A']);
    $b = Item::factory()->create(['name' => 'Barang Bulk B']);
    $c = Item::factory()->create(['name' => 'Barang Bulk C']);

    $this->actingAs($admin)
        ->from(route('items.index'))
        ->delete(route('items.bulk-destroy'), ['ids' => [$a->id, $b->id]])
        ->assertRedirect(route('items.index'))
        ->assertSessionHas('status', '2 barang dihapus.');

    expect(Item::find($a->id))->toBeNull()
        ->and(Item::find($b->id))->toBeNull()
        ->and(Item::find($c->id))->not->toBeNull();
});

it('menolak aksi massal tanpa pilihan', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->delete(route('items.bulk-destroy'), ['ids' => []])
        ->assertSessionHasErrors('ids');
});

it('menghapus banyak cabang sekaligus dan melewati cabang yang masih punya karyawan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kosong = Branch::factory()->create(['name' => 'Cabang Kosong']);
    $terisi = Branch::factory()->create(['name' => 'Cabang Terisi']);
    User::factory()->create(['role' => 'staf', 'branch_id' => $terisi->id]);

    $this->actingAs($admin)
        ->from(route('branches.index'))
        ->delete(route('branches.bulk-destroy'), ['ids' => [$kosong->id, $terisi->id]])
        ->assertRedirect(route('branches.index'))
        ->assertSessionHas('status', '1 cabang dihapus.');

    expect(Branch::find($kosong->id))->toBeNull()
        ->and(Branch::find($terisi->id))->not->toBeNull();
});

it('melewati penghapusan akun sendiri pada aksi massal pengguna', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $lain = User::factory()->create(['role' => 'manager']);

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->delete(route('users.bulk-destroy'), ['ids' => [$admin->id, $lain->id]])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('status', '1 pengguna dihapus.');

    expect(User::find($admin->id))->not->toBeNull()
        ->and(User::find($lain->id))->toBeNull();
});

it('menampilkan checkbox pilih semua dan tombol hapus terpilih di tabel', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Item::factory()->create(['name' => 'Barang Checkbox']);

    $this->actingAs($admin)->get(route('items.index'))
        ->assertOk()
        ->assertSee('data-bulk-all', false)
        ->assertSee('data-bulk-item', false)
        ->assertSee('data-bulk-submit', false)
        ->assertSee('data-bulk-confirm', false)
        ->assertSee('Hapus yang dipilih', false)
        ->assertSee(route('items.bulk-destroy'), false);
});
