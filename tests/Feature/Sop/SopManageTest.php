<?php

use App\Enums\SopCategory;
use App\Models\ActivityLog;
use App\Models\SopDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

function sopManagePayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Standar Latte',
        'category' => SopCategory::Sop->value,
        'body' => "Panaskan susu 65 derajat.\nTuang perlahan.",
        'is_active' => '1',
    ], $overrides);
}

test('manager operasional melihat modal tambah di daftar sop', function () {
    $this->actingAs(sopPageOps())
        ->get(route('sop.index'))
        ->assertOk()
        ->assertSee('Tambah Dokumen')
        ->assertSee('data-modal="sop-modal"', false)
        ->assertSee('Aktif');
});

test('staf dan admin tidak melihat modal tambah', function () {
    $this->actingAs(sopPageStaf())->get(route('sop.index'))
        ->assertOk()
        ->assertDontSee('data-modal-open="sop-modal"', false);

    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]))
        ->get(route('sop.index'))
        ->assertOk()
        ->assertDontSee('data-modal-open="sop-modal"', false);
});

test('manager operasional bisa menyimpan dokumen teks saja', function () {
    $ops = sopPageOps();

    $this->actingAs($ops)
        ->post(route('sop.store'), sopManagePayload())
        ->assertRedirect()
        ->assertSessionHas('status', 'Dokumen tersimpan.');

    $document = SopDocument::sole();
    expect($document->title)->toBe('Standar Latte')
        ->and($document->category)->toBe(SopCategory::Sop)
        ->and($document->uploaded_by)->toBe($ops->id)
        ->and($document->is_active)->toBeTrue()
        ->and($document->pdf_path)->toBeNull();
});

test('manager operasional bisa menyimpan dokumen pdf saja', function () {
    $this->actingAs(sopPageOps())
        ->post(route('sop.store'), sopManagePayload([
            'category' => SopCategory::Resep->value,
            'body' => '',
            'pdf' => UploadedFile::fake()->create('resep.pdf', 120, 'application/pdf'),
        ]))
        ->assertRedirect();

    $document = SopDocument::sole();
    expect($document->body)->toBeNull()
        ->and($document->pdf_path)->not->toBeNull();

    Storage::disk('local')->assertExists($document->pdf_path);
});

test('manager operasional bisa menyimpan teks dan pdf sekaligus', function () {
    $this->actingAs(sopPageOps())
        ->post(route('sop.store'), sopManagePayload([
            'pdf' => UploadedFile::fake()->create('lengkap.pdf', 80, 'application/pdf'),
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(SopDocument::sole()->pdf_path)->not->toBeNull();
});

test('simpan tanpa teks maupun pdf ditolak', function () {
    $this->actingAs(sopPageOps())
        ->post(route('sop.store'), sopManagePayload(['body' => '']))
        ->assertSessionHasErrors('body');

    expect(SopDocument::count())->toBe(0);
});

test('pdf bukan pdf dan melebihi 10 mb ditolak', function () {
    $this->actingAs(sopPageOps())
        ->post(route('sop.store'), sopManagePayload([
            'pdf' => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
        ]))
        ->assertSessionHasErrors('pdf');

    $this->actingAs(sopPageOps())
        ->post(route('sop.store'), sopManagePayload([
            'pdf' => UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('pdf');

    expect(SopDocument::count())->toBe(0);
});

test('staf dan admin ditolak saat menyimpan', function () {
    $this->actingAs(sopPageStaf())->post(route('sop.store'), sopManagePayload())->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]))
        ->post(route('sop.store'), sopManagePayload())
        ->assertForbidden();

    expect(SopDocument::count())->toBe(0);
});

test('manager operasional bisa mengubah judul dan isi', function () {
    $ops = sopPageOps();
    $document = sopPageDoc(['uploaded_by' => $ops->id]);

    $this->actingAs($ops)
        ->get(route('sop.show', $document))
        ->assertOk()
        ->assertSee('Standar Espresso')
        ->assertSee('data-modal="ubah-sop-modal"', false);

    $this->actingAs($ops)
        ->put(route('sop.update', $document), sopManagePayload([
            'title' => 'Standar Espresso Baru',
            'body' => 'Giling 20 gram.',
            'is_active' => '0',
        ]))
        ->assertRedirect(route('sop.show', $document))
        ->assertSessionHas('status', 'Dokumen diperbarui.');

    $document->refresh();
    expect($document->title)->toBe('Standar Espresso Baru')
        ->and($document->body)->toBe('Giling 20 gram.')
        ->and($document->is_active)->toBeFalse()
        ->and($document->uploaded_by)->toBe($ops->id);
});

test('mengganti pdf menghapus berkas lama dan mempertahankan pengunggah', function () {
    $ops = sopPageOps();
    $pembuatLain = sopPageOps();
    $lama = 'sop/lama.pdf';
    Storage::disk('local')->put($lama, '%PDF-1.4 lama');
    $document = sopPageDoc(['uploaded_by' => $pembuatLain->id, 'pdf_path' => $lama]);

    $this->actingAs($ops)
        ->put(route('sop.update', $document), sopManagePayload([
            'pdf' => UploadedFile::fake()->create('baru.pdf', 60, 'application/pdf'),
        ]))
        ->assertRedirect();

    $document->refresh();
    Storage::disk('local')->assertMissing($lama);
    Storage::disk('local')->assertExists($document->pdf_path);
    expect($document->pdf_path)->not->toBe($lama)
        ->and($document->uploaded_by)->toBe($pembuatLain->id);
});

test('staf dan admin ditolak saat mengubah', function () {
    $document = sopPageDoc();

    $this->actingAs(sopPageStaf())
        ->put(route('sop.update', $document), sopManagePayload(['title' => 'Diubah Staf']))
        ->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]))
        ->put(route('sop.update', $document), sopManagePayload(['title' => 'Diubah Admin']))
        ->assertForbidden();

    expect($document->refresh()->title)->toBe('Standar Espresso');
});

test('menonaktifkan dokumen tidak menghapus baris berkas maupun riwayat aktif', function () {
    $ops = sopPageOps();
    $path = 'sop/tetap.pdf';
    Storage::disk('local')->put($path, '%PDF-1.4 tetap');
    $document = sopPageDoc(['uploaded_by' => $ops->id, 'pdf_path' => $path]);
    $logAwal = ActivityLog::count();

    $this->actingAs($ops)
        ->delete(route('sop.destroy', $document))
        ->assertRedirect(route('sop.index'))
        ->assertSessionHas('status', 'Dokumen dinonaktifkan. Dokumen tetap ada di riwayat.');

    expect(SopDocument::count())->toBe(1)
        ->and($document->refresh()->is_active)->toBeFalse()
        ->and(ActivityLog::count())->toBe($logAwal + 1);

    Storage::disk('local')->assertExists($path);
    expect(ActivityLog::latest('id')->first()->action)->toBe('update');
});

test('admin dan staf ditolak saat menonaktifkan', function () {
    $document = sopPageDoc();

    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]))
        ->delete(route('sop.destroy', $document))
        ->assertForbidden();
    $this->actingAs(sopPageStaf())
        ->delete(route('sop.destroy', $document))
        ->assertForbidden();

    expect($document->refresh()->is_active)->toBeTrue();
});

test('daftar menyembunyikan nonaktif secara default tetapi bisa difilter', function () {
    $ops = sopPageOps();
    $aktif = sopPageDoc(['title' => 'Dokumen Aktif', 'uploaded_by' => $ops->id]);
    $nonaktif = sopPageDoc(['title' => 'Dokumen Nonaktif', 'uploaded_by' => $ops->id, 'is_active' => false]);

    $this->actingAs($ops)->get(route('sop.index'))
        ->assertOk()
        ->assertSee('Dokumen Aktif')
        ->assertDontSee('Dokumen Nonaktif');

    $this->actingAs($ops)->get(route('sop.index', ['status' => 'nonaktif']))
        ->assertOk()
        ->assertSee('Dokumen Nonaktif')
        ->assertDontSee('Dokumen Aktif');
});

test('tombol kelola hanya dirender untuk manager operasional', function () {
    $ops = sopPageOps();
    $document = sopPageDoc(['uploaded_by' => $ops->id]);

    $this->actingAs($ops)->get(route('sop.index'))->assertSee('Tambah Dokumen');
    $this->actingAs($ops)->get(route('sop.show', $document))
        ->assertSee('data-modal-open="ubah-sop-modal"', false)
        ->assertSee('Nonaktifkan');

    foreach ([sopPageStaf(), User::factory()->create(['role' => 'admin', 'is_active' => true])] as $denied) {
        $this->actingAs($denied)->get(route('sop.index'))->assertDontSee('Tambah Dokumen');
        $this->actingAs($denied)->get(route('sop.show', $document))
            ->assertDontSee('data-modal-open="ubah-sop-modal"', false)
            ->assertDontSee('Nonaktifkan');
    }
});
