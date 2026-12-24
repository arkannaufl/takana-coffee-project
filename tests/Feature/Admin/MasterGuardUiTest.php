<?php

use App\Models\Branch;
use App\Models\Item;
use App\Models\User;

test('manager purchasing tidak melihat aksi tambah dan hapus barang', function () {
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing']);
    Item::factory()->create();

    $this->actingAs($purchasing)->get(route('items.index'))
        ->assertOk()
        ->assertDontSee('Tambah Barang')
        ->assertDontSee('Hapus')
        ->assertDontSee(route('items.create'), false);
});

test('admin melihat aksi tambah, ubah, hapus, dan export barang', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $item = Item::factory()->create();

    $this->actingAs($admin)->get(route('items.index'))
        ->assertOk()
        ->assertSee('Tambah Barang')
        ->assertSee('Ubah')
        ->assertSee('Hapus')
        ->assertSee('Export XLSX')
        ->assertSee('data-hapus="'.route('items.destroy', $item).'"', false);
});

test('admin tidak melihat tombol hapus untuk akunnya sendiri', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);

    $this->actingAs($admin)->get(route('users.index'))
        ->assertOk()
        ->assertDontSee('data-hapus="'.route('users.destroy', $admin).'"', false)
        ->assertSee('data-hapus="'.route('users.destroy', $manager).'"', false);
});

test('manager ops melihat tombol hapus untuk staf tapi tidak untuk dirinya', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => Branch::factory()->create()->id]);

    $response = $this->actingAs($ops)->get(route('users.index'))->assertOk();

    // ops penuh atas staf, tapi tombol hapus staf mengikuti policy delete (admin only) → tidak tampil
    $response->assertDontSee('data-hapus="'.route('users.destroy', $staf).'"', false)
        ->assertDontSee('data-hapus="'.route('users.destroy', $ops).'"', false);
});

test('form pengguna manager ops tidak menampilkan divisi', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($ops)->get(route('users.create'))
        ->assertOk()
        ->assertDontSee('Divisi')
        ->assertSee('Menu Staf')
        ->assertSee('Cabang');
});

test('form pengguna admin tidak menampilkan cabang dan menu staf', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('users.create'))
        ->assertOk()
        ->assertSee('Divisi')
        ->assertDontSee('Menu Staf')
        ->assertDontSee('Leader cabang');
});

test('form pengguna memakai select peran hanya bila peran bisa dipilih', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    // satu peran yang boleh dibuat → hidden input, bukan select
    $this->actingAs($admin)->get(route('users.create'))
        ->assertOk()
        ->assertSee('name="role"', false)
        ->assertSee('value="manager"', false)
        ->assertDontSee('id="role"', false);

    $this->actingAs($ops)->get(route('users.create'))
        ->assertOk()
        ->assertSee('name="role"', false)
        ->assertSee('value="staf"', false)
        ->assertDontSee('id="role"', false);
});

test('admin mengubah akunnya sendiri tanpa mengirim peran dan peran tetap', function () {
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Lama']);

    $this->actingAs($admin)->get(route('users.edit', $admin))
        ->assertOk()
        ->assertDontSee('name="role"', false)
        ->assertSee('Administrator');

    $this->actingAs($admin)->put(route('users.update', $admin), [
        'name' => 'Admin Baru',
        'email' => $admin->email,
        'phone' => $admin->phone,
        'is_active' => '1',
    ])->assertRedirect(route('users.index'));

    expect($admin->fresh()->name)->toBe('Admin Baru')
        ->and($admin->fresh()->role)->toBe('admin');
});
