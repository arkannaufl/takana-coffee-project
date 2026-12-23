<?php

use App\Enums\SopCategory;
use App\Http\Requests\Sop\SopDocumentRequest;
use App\Models\Branch;
use App\Models\SopDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Validator;

uses(RefreshDatabase::class);

function sopPolicyOps(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
}

function sopPolicyAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function sopPolicyFinance(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function sopPolicyPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

function sopPolicyStaf(array $attributes = []): User
{
    $branch = Branch::factory()->create();

    return User::factory()->create(array_merge([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => [],
        'is_active' => true,
    ], $attributes));
}

function sopPolicyCompro(): User
{
    return User::factory()->create(['role' => 'admin_compro', 'is_active' => true]);
}

function sopPolicyRow(array $attributes = []): SopDocument
{
    return SopDocument::create(array_merge([
        'title' => 'Standar Espresso',
        'category' => SopCategory::Sop,
        'body' => 'Giling 18 gram, ekstraksi 25 detik.',
        'uploaded_by' => sopPolicyOps()->id,
        'is_active' => true,
    ], $attributes));
}

/**
 * Bangun validator dari request sungguhan tanpa melewati HTTP.
 *
 * Request ikut diisi `replace()` + `files`, karena aturan `after()` membaca
 * `$this->input('body')` dan `$this->hasFile('pdf')` dari request, bukan dari
 * array data yang diberikan ke validator.
 */
function sopValidate(array $data, ?SopDocument $document = null): Validator
{
    $request = new SopDocumentRequest;
    $request->replace($data);

    if (isset($data['pdf'])) {
        $request->files->set('pdf', $data['pdf']);
    }

    if ($document !== null) {
        // `bind()` mengisi daftar parameter dari URI, lalu `setParameter()` menimpanya
        // dengan instance model — meniru route model binding sungguhan.
        $route = new Route(['PUT'], 'sop/{sopDocument}', []);
        $route->bind(Request::create('/sop/'.$document->id, 'PUT'));
        $route->setParameter('sopDocument', $document);
        $request->setRouteResolver(fn () => $route);
    }

    $validator = ValidatorFacade::make($data, $request->rules(), $request->messages());

    foreach ($request->after() as $callback) {
        $callback($validator);
    }

    return $validator;
}

test('gate membaca dokumen terbuka untuk admin manager ops dan semua staf', function () {
    $document = sopPolicyRow();

    $admin = sopPolicyAdmin();
    $ops = sopPolicyOps();
    $staf = sopPolicyStaf();
    $leader = sopPolicyStaf(['is_leader' => true, 'staff_menus' => ['penilaian_karyawan']]);
    $finance = sopPolicyFinance();
    $purchasing = sopPolicyPurchasing();
    $compro = sopPolicyCompro();

    foreach ([$admin, $ops, $staf, $leader] as $allowed) {
        expect(Gate::forUser($allowed)->allows('sop.viewAny'))->toBeTrue()
            ->and(Gate::forUser($allowed)->allows('sop.view', $document))->toBeTrue();
    }

    foreach ([$finance, $purchasing, $compro] as $denied) {
        expect(Gate::forUser($denied)->allows('sop.viewAny'))->toBeFalse()
            ->and(Gate::forUser($denied)->allows('sop.view', $document))->toBeFalse();
    }
});

test('gate kelola hanya untuk manager operasional', function () {
    $document = sopPolicyRow();
    $ops = sopPolicyOps();

    expect(Gate::forUser($ops)->allows('sop.create'))->toBeTrue()
        ->and(Gate::forUser($ops)->allows('sop.update', $document))->toBeTrue()
        ->and(Gate::forUser($ops)->allows('sop.delete', $document))->toBeTrue();

    foreach ([sopPolicyAdmin(), sopPolicyStaf(), sopPolicyStaf(['is_leader' => true]), sopPolicyFinance(), sopPolicyPurchasing(), sopPolicyCompro()] as $denied) {
        expect(Gate::forUser($denied)->allows('sop.create'))->toBeFalse()
            ->and(Gate::forUser($denied)->allows('sop.update', $document))->toBeFalse()
            ->and(Gate::forUser($denied)->allows('sop.delete', $document))->toBeFalse();
    }
});

test('gate export hanya untuk admin dan manager operasional', function () {
    expect(Gate::forUser(sopPolicyAdmin())->allows('sop.export'))->toBeTrue()
        ->and(Gate::forUser(sopPolicyOps())->allows('sop.export'))->toBeTrue()
        ->and(Gate::forUser(sopPolicyStaf())->allows('sop.export'))->toBeFalse()
        ->and(Gate::forUser(sopPolicyStaf(['is_leader' => true]))->allows('sop.export'))->toBeFalse()
        ->and(Gate::forUser(sopPolicyFinance())->allows('sop.export'))->toBeFalse()
        ->and(Gate::forUser(sopPolicyPurchasing())->allows('sop.export'))->toBeFalse()
        ->and(Gate::forUser(sopPolicyCompro())->allows('sop.export'))->toBeFalse();
});

test('request menolak judul kosong atau kepanjangan dan kategori asing', function () {
    $tanpaJudul = sopValidate(['title' => '', 'category' => 'sop', 'body' => 'Isi.']);
    expect($tanpaJudul->errors()->has('title'))->toBeTrue();

    $judulPanjang = sopValidate(['title' => str_repeat('a', 201), 'category' => 'sop', 'body' => 'Isi.']);
    expect($judulPanjang->errors()->has('title'))->toBeTrue();

    $kategoriAsing = sopValidate(['title' => 'SOP Uji', 'category' => 'lainnya', 'body' => 'Isi.']);
    expect($kategoriAsing->errors()->has('category'))->toBeTrue();

    $tanpaKategori = sopValidate(['title' => 'SOP Uji', 'body' => 'Isi.']);
    expect($tanpaKategori->errors()->has('category'))->toBeTrue();
});

test('request menuntut minimal salah satu dari isi teks atau pdf', function () {
    $kosong = sopValidate(['title' => 'SOP Uji', 'category' => 'sop']);
    expect($kosong->errors()->has('body'))->toBeTrue()
        ->and($kosong->errors()->first('body'))->toBe('Isi teks atau unggah PDF, minimal salah satu.');

    $bodyKosongSpasi = sopValidate(['title' => 'SOP Uji', 'category' => 'sop', 'body' => '   ']);
    expect($bodyKosongSpasi->errors()->has('body'))->toBeTrue();
});

test('request menerima teks saja, pdf saja, atau keduanya', function () {
    $teks = sopValidate(['title' => 'SOP Uji', 'category' => 'sop', 'body' => 'Isi teks lengkap.']);
    expect($teks->fails())->toBeFalse();

    $pdf = sopValidate([
        'title' => 'Resep Uji',
        'category' => 'resep',
        'pdf' => UploadedFile::fake()->create('resep.pdf', 200, 'application/pdf'),
    ]);
    expect($pdf->fails())->toBeFalse();

    $keduanya = sopValidate([
        'title' => 'Resep Uji',
        'category' => 'resep',
        'body' => 'Isi teks.',
        'pdf' => UploadedFile::fake()->create('resep.pdf', 200, 'application/pdf'),
    ]);
    expect($keduanya->fails())->toBeFalse();
});

test('request menerima update tanpa pdf baru bila dokumen lama sudah punya pdf', function () {
    $dokumen = sopPolicyRow(['body' => null, 'pdf_path' => 'sop/lama.pdf']);

    $valid = sopValidate(['title' => 'Judul Baru', 'category' => 'sop'], $dokumen);
    expect($valid->fails())->toBeFalse();

    $dokumenTanpaPdf = sopPolicyRow(['body' => 'Isi.', 'pdf_path' => null]);
    $kosong = sopValidate(['title' => 'Judul Baru', 'category' => 'sop'], $dokumenTanpaPdf);
    expect($kosong->errors()->has('body'))->toBeTrue();
});

test('request menolak berkas selain pdf dan pdf kebesaran', function () {
    $bukanPdf = sopValidate([
        'title' => 'SOP Uji',
        'category' => 'sop',
        'pdf' => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
    ]);
    expect($bukanPdf->errors()->has('pdf'))->toBeTrue();

    $kebesaran = sopValidate([
        'title' => 'SOP Uji',
        'category' => 'sop',
        'pdf' => UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf'),
    ]);
    expect($kebesaran->errors()->has('pdf'))->toBeTrue();
});

test('request menolak isi teks melebihi dua puluh ribu karakter', function () {
    $panjang = sopValidate(['title' => 'SOP Uji', 'category' => 'sop', 'body' => str_repeat('a', 20001)]);
    expect($panjang->errors()->has('body'))->toBeTrue();

    $batas = sopValidate(['title' => 'SOP Uji', 'category' => 'sop', 'body' => str_repeat('a', 20000)]);
    expect($batas->fails())->toBeFalse();
});

test('pesan validasi memakai bahasa indonesia', function () {
    $kosong = sopValidate(['title' => '', 'category' => 'sop']);
    $messages = $kosong->errors()->all();

    expect($messages)->toContain('Judul dokumen wajib diisi.')
        ->and($messages)->toContain('Isi teks atau unggah PDF, minimal salah satu.');
});
