<?php

use App\Models\Branch;
use App\Models\User;

test('manager ops hanya melihat akun staf', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => Branch::factory()->create()->id]);
    $managerLain = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);
    $adminLain = User::factory()->create(['role' => 'admin']);
    $compro = User::factory()->create(['role' => 'admin_compro']);

    $this->actingAs($ops)->get(route('users.index'))
        ->assertOk()
        ->assertSee($staf->email)
        ->assertDontSee($managerLain->email)
        ->assertDontSee($adminLain->email)
        ->assertDontSee($compro->email);
});

test('admin tetap melihat semua akun', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => Branch::factory()->create()->id]);

    $this->actingAs($admin)->get(route('users.index'))
        ->assertOk()
        ->assertSee($manager->email)
        ->assertSee($staf->email);
});

test('export users untuk manager ops hanya berisi staf', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => Branch::factory()->create()->id]);
    User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);
    User::factory()->create(['role' => 'admin']);

    $rows = readXlsxRows($this->actingAs($ops)->get(route('exports.download', 'users')));

    expect($rows)->toHaveCount(2)
        ->and($rows[0][0])->toBe('Nama')
        ->and($rows[1][1])->toBe($staf->email);
});

test('export users untuk admin memuat manager dan staf', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => Branch::factory()->create()->id]);

    $rows = readXlsxRows($this->actingAs($admin)->get(route('exports.download', 'users')));
    $emails = array_map(fn (array $row) => $row[1], array_slice($rows, 1));

    expect($emails)->toContain($admin->email, $manager->email, $staf->email);
});

test('manager ops tidak bisa membuka form edit manager', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $managerLain = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);

    // Form ubah sudah jadi modal di daftar; penjagaannya lewat aksi simpan.
    $this->actingAs($ops)->put(route('users.update', $managerLain), [
        'name' => 'Coba Ubah',
        'email' => $managerLain->email,
    ])->assertForbidden();
});

test('form pengguna manager ops hanya menawarkan role staf', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($ops)->get(route('users.index'))
        ->assertOk()
        ->assertSee('value="staf"', false)
        ->assertDontSee('value="manager"', false);
});

test('form pengguna admin menawarkan role manager', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('users.index'))
        ->assertOk()
        ->assertSee('value="manager"', false)
        ->assertDontSee('value="staf"', false);
});
