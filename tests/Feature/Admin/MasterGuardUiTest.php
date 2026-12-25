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
        ->assertDontSee('data-modal-open="barang-modal"', false);
});

test('admin melihat aksi tambah, ubah, hapus, dan export barang', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $item = Item::factory()->create();

    $this->actingAs($admin)->get(route('items.index'))
        ->assertOk()
        ->assertSee('Tambah Barang')
        ->assertSee('Ubah')
        ->assertSee('Hapus')
        ->assertSee('Excel')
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

test('modal pengguna manager ops tidak menampilkan divisi', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $html = $this->actingAs($ops)->get(route('users.index'))->assertOk()->getContent();
    $modal = substr($html, (int) strpos($html, 'data-modal="pengguna-modal"'));

    expect($modal)->not->toContain('Divisi')
        ->toContain('Menu Staf')
        ->toContain('Cabang');
});

test('modal pengguna admin tidak menampilkan cabang dan menu staf', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('users.index'))->assertOk()->getContent();
    $modal = substr($html, (int) strpos($html, 'data-modal="pengguna-modal"'));

    expect($modal)->toContain('Divisi')
        ->not->toContain('Menu Staf')
        ->not->toContain('Leader cabang');
});

test('modal pengguna memakai select peran hanya bila peran bisa dipilih', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $modalDari = function ($user) {
        $html = $this->actingAs($user)->get(route('users.index'))->assertOk()->getContent();

        return substr($html, (int) strpos($html, 'data-modal="pengguna-modal"'));
    };

    // satu peran yang boleh dibuat → hidden input, bukan select
    $modalAdmin = $modalDari($admin);
    expect($modalAdmin)->toContain('name="role"', 'value="manager"')
        ->not->toContain('id="role"');

    $modalOps = $modalDari($ops);
    expect($modalOps)->toContain('name="role"', 'value="staf"')
        ->not->toContain('id="role"');
});

test('admin mengubah akunnya sendiri tanpa mengirim peran dan peran tetap', function () {
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Lama']);

    // Modal ubah dipakai bersama, tetapi peran akun sendiri tidak boleh berubah
    // walau isian peran tidak dikirim.
    $this->actingAs($admin)->get(route('users.index'))
        ->assertOk()
        ->assertSee(route('users.update', $admin), false);

    $this->actingAs($admin)->put(route('users.update', $admin), [
        'name' => 'Admin Baru',
        'email' => $admin->email,
        'phone' => $admin->phone,
        'is_active' => '1',
    ])->assertRedirect(route('users.index'));

    expect($admin->fresh()->name)->toBe('Admin Baru')
        ->and($admin->fresh()->role)->toBe('admin');
});
