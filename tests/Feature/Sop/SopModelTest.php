<?php

use App\Enums\SopCategory;
use App\Models\ActivityLog;
use App\Models\SopDocument;
use App\Models\User;
use App\Support\SopQuery;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function sopUser(string $role, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role' => $role,
        'is_active' => true,
    ], $attributes));
}

function sopDocument(array $attributes = []): SopDocument
{
    return SopDocument::create(array_merge([
        'title' => 'Standar Espresso',
        'category' => SopCategory::Sop,
        'body' => 'Giling 18 gram, ekstraksi 25 detik.',
        'uploaded_by' => sopUser('manager', ['division' => 'operasional'])->id,
        'is_active' => true,
    ], $attributes));
}

test('label kategori sop dan resep', function () {
    expect(SopCategory::Sop->label())->toBe('SOP')
        ->and(SopCategory::Resep->label())->toBe('Resep');
});

test('dokumen tersimpan dengan aktif secara bawaan', function () {
    $ops = sopUser('manager', ['division' => 'operasional']);

    $document = SopDocument::create([
        'title' => 'Resep Latte',
        'category' => 'resep',
        'body' => 'Espresso 30 ml + susu 150 ml.',
        'uploaded_by' => $ops->id,
    ]);

    expect($document->fresh()->is_active)->toBeTrue()
        ->and($document->fresh()->category)->toBe(SopCategory::Resep)
        ->and($document->fresh()->pdf_path)->toBeNull()
        ->and($document->fresh()->uploadedBy->id)->toBe($ops->id);
});

test('kategori di luar enum ditolak model dan database', function () {
    $ops = sopUser('manager', ['division' => 'operasional']);

    // Cast enum menolak lebih dulu di level model.
    expect(fn () => SopDocument::create([
        'title' => 'Dokumen Liar',
        'category' => 'lainnya',
        'body' => 'Isi apa saja.',
        'uploaded_by' => $ops->id,
    ]))->toThrow(ValueError::class);

    // Menembus model pun tetap ditahan constraint enum di database.
    expect(fn () => DB::table('sop_documents')->insert([
        'title' => 'Dokumen Liar',
        'category' => 'lainnya',
        'body' => 'Isi apa saja.',
        'uploaded_by' => $ops->id,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(SopDocument::count())->toBe(0);
});

test('pembuatan dokumen menulis activity log', function () {
    $ops = sopUser('manager', ['division' => 'operasional']);
    $this->actingAs($ops);

    $document = sopDocument(['uploaded_by' => $ops->id]);

    $log = ActivityLog::query()
        ->where('subject_type', SopDocument::class)
        ->where('subject_id', $document->id)
        ->where('action', 'create')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($ops->id);
});

test('daftar default hanya dokumen aktif', function () {
    $aktif = sopDocument(['title' => 'SOP Aktif']);
    $nonaktif = sopDocument(['title' => 'SOP Nonaktif', 'is_active' => false]);

    $titles = SopQuery::build(new Request)->pluck('title')->all();

    expect($titles)->toContain('SOP Aktif')
        ->and($titles)->not->toContain('SOP Nonaktif')
        ->and($titles)->toHaveCount(1);
});

test('filter status nonaktif dan semua', function () {
    sopDocument(['title' => 'SOP Aktif']);
    sopDocument(['title' => 'SOP Nonaktif', 'is_active' => false]);

    $nonaktif = SopQuery::build(new Request(['status' => 'nonaktif']))->pluck('title')->all();
    $semua = SopQuery::build(new Request(['status' => 'semua']))->pluck('title')->all();

    expect($nonaktif)->toBe(['SOP Nonaktif'])
        ->and($semua)->toEqualCanonicalizing(['SOP Aktif', 'SOP Nonaktif']);
});

test('filter kategori dan pencarian judul', function () {
    sopDocument(['title' => 'Standar Espresso', 'category' => 'sop']);
    sopDocument(['title' => 'Resep Caramel', 'category' => 'resep']);

    $resep = SopQuery::build(new Request(['category' => 'resep']))->pluck('title')->all();
    $cari = SopQuery::build(new Request(['q' => 'espresso']))->pluck('title')->all();
    $kategoriLiar = SopQuery::build(new Request(['category' => 'lainnya']))->pluck('title')->all();

    expect($resep)->toBe(['Resep Caramel'])
        ->and($cari)->toBe(['Standar Espresso'])
        ->and($kategoriLiar)->toHaveCount(2);
});

test('daftar diurutkan menurut judul', function () {
    sopDocument(['title' => 'Resep Zebra']);
    sopDocument(['title' => 'SOP Alpha']);
    sopDocument(['title' => 'Resep Mocha']);

    expect(SopQuery::build(new Request)->pluck('title')->all())
        ->toBe(['Resep Mocha', 'Resep Zebra', 'SOP Alpha']);
});

test('kolom tabel dan export', function () {
    $ops = sopUser('manager', ['division' => 'operasional']);
    $teks = sopDocument(['title' => 'SOP Teks', 'uploaded_by' => $ops->id]);
    $pdf = sopDocument(['title' => 'Resep PDF', 'category' => 'resep', 'body' => null, 'pdf_path' => 'sop/resep.pdf', 'uploaded_by' => $ops->id]);
    $keduanya = sopDocument(['title' => 'SOP Dua', 'pdf_path' => 'sop/dua.pdf', 'uploaded_by' => $ops->id]);
    $nonaktif = sopDocument(['title' => 'SOP Mati', 'is_active' => false, 'uploaded_by' => $ops->id]);

    $columns = SopQuery::columns();

    expect(array_keys($columns))->toBe([
        'Judul',
        'Kategori',
        'Isi',
        'Status',
        'Diunggah oleh',
        'Diunggah',
    ])
        ->and($columns['Kategori']($pdf))->toBe('Resep')
        ->and($columns['Isi']($teks))->toBe('Teks')
        ->and($columns['Isi']($pdf))->toBe('PDF')
        ->and($columns['Isi']($keduanya))->toBe('Teks + PDF')
        ->and($columns['Status']($teks))->toBe('Aktif')
        ->and($columns['Status']($nonaktif))->toBe('Nonaktif')
        ->and($columns['Diunggah oleh']($teks))->toBe($ops->name);
});
