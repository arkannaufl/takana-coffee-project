<?php

use App\Models\Branch;
use App\Models\Item;
use App\Models\User;

test('export cabang memuat kolom lengkap dan semua baris', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Branch::factory()->count(4)->create();

    $rows = readXlsxRows($this->actingAs($admin)->get(route('exports.download', 'branches'))->assertOk());

    expect($rows[0])->toBe(['Nama', 'Alamat', 'Latitude', 'Longitude', 'Radius (m)', 'Aktif'])
        ->and($rows)->toHaveCount(5);
});

test('export barang memuat harga satuan hasil bagi harga kemas', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Item::factory()->create(['package_qty' => 12, 'package_price' => 120000]);

    $rows = readXlsxRows($this->actingAs($admin)->get(route('exports.download', 'items'))->assertOk());

    $header = $rows[0];
    $unitColumn = array_search('Harga Satuan', $header, true);

    expect($unitColumn)->not->toBeFalse()
        ->and((float) $rows[1][$unitColumn])->toBe(10000.0);
});

test('export pengguna untuk admin memuat manager dan staf', function () {
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Satu']);
    User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'name' => 'Manager Satu']);
    $branch = Branch::factory()->create();
    User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'name' => 'Staf Satu']);

    $rows = readXlsxRows($this->actingAs($admin)->get(route('exports.download', 'users'))->assertOk());
    $names = array_column(array_slice($rows, 1), 0);

    expect($names)->toContain('Manager Satu')->toContain('Staf Satu');
});

test('export pengguna untuk manager ops hanya berisi staf', function () {
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'name' => 'Ops Satu']);
    User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'name' => 'Manager Lain']);
    $branch = Branch::factory()->create();
    User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'name' => 'Staf Satu']);

    $rows = readXlsxRows($this->actingAs($ops)->get(route('exports.download', 'users'))->assertOk());
    $names = array_column(array_slice($rows, 1), 0);

    expect($names)->toBe(['Staf Satu']);
});

test('staf tidak boleh mengunduh export master data', function () {
    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => Branch::factory()->create()->id]);

    foreach (['branches', 'users', 'items'] as $subject) {
        $this->actingAs($staf)->get(route('exports.download', $subject))->assertForbidden();
    }
});
