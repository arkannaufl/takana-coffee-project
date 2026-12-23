<?php

use App\Enums\SopCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

function sopExpAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function sopExpKeuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function sopExpPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

function sopExpCompro(): User
{
    return User::factory()->create(['role' => 'admin_compro', 'is_active' => true]);
}

function sopExpDownload(array $query = []): TestResponse
{
    return test()->get(route('exports.download', array_merge(['subject' => 'sop'], $query)));
}

test('export daftar sop memuat header dan seluruh baris', function () {
    $ops = sopPageOps();
    sopPageDoc(['title' => 'Standar Espresso', 'uploaded_by' => $ops->id]);
    sopPageDoc(['title' => 'Resep Caramel', 'category' => SopCategory::Resep, 'uploaded_by' => $ops->id]);

    $response = $this->actingAs(sopExpAdmin())->get(route('exports.download', ['subject' => 'sop']));
    $response->assertOk();

    $rows = readXlsxRows($response);

    expect($rows[0])->toBe(['Judul', 'Kategori', 'Isi', 'Status', 'Diunggah oleh', 'Diunggah'])
        ->and($rows)->toHaveCount(3)
        ->and($rows[1][0])->toBe('Resep Caramel')
        ->and($rows[1][1])->toBe('Resep')
        ->and($rows[1][3])->toBe('Aktif')
        ->and($rows[2][0])->toBe('Standar Espresso')
        ->and($rows[2][1])->toBe('SOP')
        ->and($rows[2][4])->toBe($ops->name);
});

test('status nonaktif ditulis sebagai teks nonaktif', function () {
    sopPageDoc(['title' => 'SOP Lama', 'is_active' => false]);

    $rows = readXlsxRows($this->actingAs(sopExpAdmin())->get(route('exports.download', [
        'subject' => 'sop',
        'status' => 'nonaktif',
    ]))->assertOk());

    expect($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('SOP Lama')
        ->and($rows[1][3])->toBe('Nonaktif');
});

test('filter kategori pencarian dan status mengubah isi file', function () {
    sopPageDoc(['title' => 'Standar Espresso', 'category' => SopCategory::Sop]);
    sopPageDoc(['title' => 'Resep Caramel', 'category' => SopCategory::Resep]);
    sopPageDoc(['title' => 'Resep Tersembunyi', 'category' => SopCategory::Resep, 'is_active' => false]);

    $resep = readXlsxRows($this->actingAs(sopExpAdmin())->get(route('exports.download', [
        'subject' => 'sop',
        'category' => 'resep',
    ]))->assertOk());

    expect($resep)->toHaveCount(2)
        ->and($resep[1][0])->toBe('Resep Caramel');

    $cari = readXlsxRows($this->actingAs(sopExpAdmin())->get(route('exports.download', [
        'subject' => 'sop',
        'q' => 'espresso',
    ]))->assertOk());

    expect($cari)->toHaveCount(2)
        ->and($cari[1][0])->toBe('Standar Espresso');

    $semua = readXlsxRows($this->actingAs(sopExpAdmin())->get(route('exports.download', [
        'subject' => 'sop',
        'status' => 'semua',
    ]))->assertOk());

    expect($semua)->toHaveCount(4);
});

test('wewenang export hanya admin dan manager operasional', function () {
    sopPageDoc(['title' => 'Dokumen Wewenang']);

    $this->actingAs(sopExpAdmin())->get(route('exports.download', ['subject' => 'sop']))->assertOk();
    $this->actingAs(sopPageOps())->get(route('exports.download', ['subject' => 'sop']))->assertOk();

    foreach ([sopExpKeuangan(), sopExpPurchasing(), sopExpCompro(), sopPageStaf()] as $denied) {
        $this->actingAs($denied)->get(route('exports.download', ['subject' => 'sop']))->assertForbidden();
    }
});

test('tombol export dirender untuk admin dan manager operasional saja', function () {
    sopPageDoc(['title' => 'Dokumen Tombol']);

    $admin = $this->actingAs(sopExpAdmin())->get(route('sop.index'))->assertOk();
    expect($admin->getContent())->toContain(route('exports.download', ['subject' => 'sop']));

    $ops = $this->actingAs(sopPageOps())->get(route('sop.index'))->assertOk();
    expect($ops->getContent())->toContain(route('exports.download', ['subject' => 'sop']));

    $staf = $this->actingAs(sopPageStaf())->get(route('sop.index'))->assertOk();
    expect($staf->getContent())->not->toContain(route('exports.download', ['subject' => 'sop']));
});
