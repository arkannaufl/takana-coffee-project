<?php

use App\Enums\SopCategory;
use App\Models\Branch;
use App\Models\SopDocument;
use App\Models\SopDocument as SopModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function sopPageOps(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
}

function sopPageStaf(array $attributes = []): User
{
    $branch = Branch::factory()->create();

    return User::factory()->create(array_merge([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => [],
        'is_active' => true,
    ], $attributes));
}

function sopPageDoc(array $attributes = []): SopDocument
{
    return SopModel::create(array_merge([
        'title' => 'Standar Espresso',
        'category' => SopCategory::Sop,
        'body' => "Giling 18 gram.\nEkstraksi 25 detik.",
        'uploaded_by' => sopPageOps()->id,
        'is_active' => true,
    ], $attributes));
}

/**
 * Tulis PDF sungguhan ke disk palsu supaya isi respons bisa diperiksa.
 * `UploadedFile::fake()->create()` menulis 0 byte, jadi jalur unggah tidak dipakai di sini.
 */
function sopPagePdf(string $path = 'sop/resep.pdf'): string
{
    Storage::disk('local')->put($path, "%PDF-1.4\n%uji\n");

    return $path;
}

beforeEach(function () {
    Storage::fake('local');
});

test('staf non-leader tanpa checklist bisa membaca daftar dan detail tanpa tombol kelola', function () {
    $staf = sopPageStaf();
    $teks = sopPageDoc(['title' => 'SOP Teks Uji']);
    sopPageDoc(['title' => 'Resep PDF Uji', 'category' => 'resep', 'body' => null, 'pdf_path' => sopPagePdf()]);

    $this->actingAs($staf)
        ->get(route('sop.index'))
        ->assertOk()
        ->assertSee('SOP Teks Uji')
        ->assertSee('Resep PDF Uji')
        ->assertDontSee('Tambah Dokumen');

    // "Ubah" tidak bisa dipakai sebagai penanda: header layout memuat aria-label "Ubah tema".
    $this->actingAs($staf)
        ->get(route('sop.show', $teks))
        ->assertOk()
        ->assertSee('Giling 18 gram.')
        ->assertDontSee('Nonaktifkan')
        ->assertDontSee('data-modal-open="ubah-sop-modal"', false);
});

test('staf bisa mengunduh pdf dokumen', function () {
    $staf = sopPageStaf();
    $document = sopPageDoc(['title' => 'Resep Unduh', 'category' => 'resep', 'body' => null, 'pdf_path' => sopPagePdf('sop/unduh.pdf')]);

    $response = $this->actingAs($staf)->get(route('sop.pdf', $document));

    $response->assertOk();
    expect($response->streamedContent())->toStartWith('%PDF');
});

test('leader dan admin bisa membaca dokumen', function () {
    $leader = sopPageStaf(['is_leader' => true, 'staff_menus' => ['penilaian_karyawan']]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $document = sopPageDoc(['title' => 'SOP Bersama', 'pdf_path' => sopPagePdf('sop/bersama.pdf')]);

    $this->actingAs($leader)->get(route('sop.index'))->assertOk()->assertSee('SOP Bersama');
    $this->actingAs($leader)->get(route('sop.show', $document))->assertOk()->assertSee('SOP Bersama');
    $this->actingAs($leader)->get(route('sop.pdf', $document))->assertOk();

    $this->actingAs($admin)->get(route('sop.index'))->assertOk()->assertSee('SOP Bersama');
    $this->actingAs($admin)->get(route('sop.show', $document))->assertOk();
    $this->actingAs($admin)->get(route('sop.pdf', $document))->assertOk();
});

test('manager operasional bisa membaca dokumen', function () {
    $ops = sopPageOps();
    $document = sopPageDoc(['pdf_path' => sopPagePdf('sop/ops.pdf')]);

    $this->actingAs($ops)->get(route('sop.index'))->assertOk();
    $this->actingAs($ops)->get(route('sop.show', $document))->assertOk();
    $this->actingAs($ops)->get(route('sop.pdf', $document))->assertOk();
});

test('manager divisi lain dan admin compro ditolak', function () {
    $document = sopPageDoc();

    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $compro = User::factory()->create(['role' => 'admin_compro', 'is_active' => true]);

    foreach ([$finance, $purchasing, $compro] as $denied) {
        $this->actingAs($denied)->get(route('sop.index'))->assertForbidden();
        $this->actingAs($denied)->get(route('sop.show', $document))->assertForbidden();
    }
});

test('pdf yang tidak ada di storage menghasilkan 404', function () {
    $staf = sopPageStaf();
    $document = sopPageDoc(['body' => null, 'pdf_path' => 'sop/hilang.pdf']);

    $this->actingAs($staf)->get(route('sop.pdf', $document))->assertNotFound();
});

test('dokumen nonaktif tetap bisa dibuka lewat tautan langsung', function () {
    $staf = sopPageStaf();
    $document = sopPageDoc(['title' => 'SOP Lama', 'is_active' => false]);

    $this->actingAs($staf)->get(route('sop.show', $document))->assertOk()->assertSee('SOP Lama');
});

test('filter daftar mengikuti kategori status dan pencarian', function () {
    $staf = sopPageStaf();
    sopPageDoc(['title' => 'Standar Espresso', 'category' => 'sop']);
    sopPageDoc(['title' => 'Resep Caramel', 'category' => 'resep']);
    sopPageDoc(['title' => 'Resep Nonaktif', 'category' => 'resep', 'is_active' => false]);

    $this->actingAs($staf)
        ->get(route('sop.index'))
        ->assertOk()
        ->assertViewHas('documents', fn ($documents) => $documents->pluck('title')->all() === ['Resep Caramel', 'Standar Espresso']);

    $this->actingAs($staf)
        ->get(route('sop.index', ['category' => 'resep']))
        ->assertOk()
        ->assertViewHas('documents', fn ($documents) => $documents->pluck('title')->all() === ['Resep Caramel']);

    $this->actingAs($staf)
        ->get(route('sop.index', ['status' => 'nonaktif']))
        ->assertOk()
        ->assertViewHas('documents', fn ($documents) => $documents->pluck('title')->all() === ['Resep Nonaktif']);

    $this->actingAs($staf)
        ->get(route('sop.index', ['q' => 'espresso']))
        ->assertOk()
        ->assertViewHas('documents', fn ($documents) => $documents->pluck('title')->all() === ['Standar Espresso']);
});

test('daftar kosong menampilkan keterangan kosong', function () {
    $this->actingAs(sopPageStaf())
        ->get(route('sop.index'))
        ->assertOk()
        ->assertSee('Belum ada dokumen.');
});

test('daftar memuat filter dan badge kategori', function () {
    $document = sopPageDoc(['title' => 'Standar Espresso', 'category' => 'sop']);
    sopPageDoc(['title' => 'Resep Caramel', 'category' => 'resep']);

    $this->actingAs(sopPageStaf())
        ->get(route('sop.index'))
        ->assertOk()
        ->assertSee('SOP & Resep')
        ->assertSee(route('sop.show', $document), false)
        ->assertSee('Kategori')
        ->assertSee('Status');
});
