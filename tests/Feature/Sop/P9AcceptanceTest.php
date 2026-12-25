<?php

use App\Enums\SopCategory;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\SopDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-23 09:00:00');
    Storage::fake('local');
});

afterEach(function () {
    Carbon::setTestNow();
});

function p9Ops(): User
{
    return User::factory()->create(['name' => 'Ops P9', 'role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
}

function p9Staf(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Staf P9',
        'role' => 'staf',
        'branch_id' => Branch::factory()->create()->id,
        'staff_menus' => [],
        'is_active' => true,
    ], $attributes));
}

test('alur FR-13 utuh lintas role', function () {
    $ops = p9Ops();
    $admin = User::factory()->create(['name' => 'Admin P9', 'role' => 'admin', 'is_active' => true]);
    $stafA = p9Staf(['name' => 'Staf A P9']);
    $leaderA = p9Staf(['name' => 'Leader A P9', 'is_leader' => true, 'staff_menus' => ['penilaian_karyawan']]);
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $compro = User::factory()->create(['role' => 'admin_compro', 'is_active' => true]);

    // (a) Ops menyimpan SOP teks.
    $this->actingAs($ops)
        ->post(route('sop.store'), [
            'title' => 'Standar Espresso',
            'category' => SopCategory::Sop->value,
            'body' => "Giling 18 gram.\nEkstraksi 25 detik.",
            'is_active' => '1',
        ])
        ->assertRedirect();

    $sop = SopDocument::where('title', 'Standar Espresso')->sole();
    expect($sop->uploaded_by)->toBe($ops->id)
        ->and($sop->is_active)->toBeTrue()
        ->and($sop->pdf_path)->toBeNull();

    // (b) Ops menyimpan resep ber-PDF.
    $this->actingAs($ops)
        ->post(route('sop.store'), [
            'title' => 'Espresso Caramel',
            'category' => SopCategory::Resep->value,
            'body' => '',
            // `create()` menulis 0 byte; isi respons PDF diuji, jadi pakai konten nyata.
            'pdf' => UploadedFile::fake()->createWithContent('espresso-caramel.pdf', "%PDF-1.4\n%uji\n"),
            'is_active' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $resep = SopDocument::where('title', 'Espresso Caramel')->sole();
    expect($resep->pdf_path)->not->toBeNull();
    Storage::disk('local')->assertExists($resep->pdf_path);

    // (c) Staf non-leader dan leader bisa membaca daftar, detail, dan PDF.
    foreach ([$stafA, $leaderA] as $pembaca) {
        $this->actingAs($pembaca)->get(route('sop.index'))
            ->assertOk()
            ->assertSee('Standar Espresso')
            ->assertSee('Espresso Caramel');

        $this->actingAs($pembaca)->get(route('sop.show', $sop))
            ->assertOk()
            ->assertSee('Giling 18 gram.');

        $pdf = $this->actingAs($pembaca)->get(route('sop.pdf', $resep));
        $pdf->assertOk();
        expect($pdf->streamedContent())->toStartWith('%PDF');
    }

    // (d) Admin hanya membaca.
    $this->actingAs($admin)->get(route('sop.index'))->assertOk();
    $this->actingAs($admin)->get(route('sop.show', $sop))->assertOk();
    $this->actingAs($admin)->get(route('sop.index'))->assertOk()
        ->assertDontSee('data-modal-open="sop-modal"', false);
    $this->actingAs($admin)->post(route('sop.store'), ['title' => 'X', 'category' => 'sop', 'body' => 'Y'])->assertForbidden();
    $this->actingAs($admin)->put(route('sop.update', $sop), ['title' => 'X', 'category' => 'sop', 'body' => 'Y'])->assertForbidden();
    $this->actingAs($admin)->delete(route('sop.destroy', $sop))->assertForbidden();

    // (e) Manager divisi lain dan compro ditolak total.
    foreach ([$keuangan, $purchasing, $compro] as $ditolak) {
        $this->actingAs($ditolak)->get(route('sop.index'))->assertForbidden();
        $this->actingAs($ditolak)->get(route('sop.show', $sop))->assertForbidden();
        $this->actingAs($ditolak)->get(route('sop.pdf', $resep))->assertForbidden();
    }

    // (f) Staf tidak boleh menyimpan.
    $this->actingAs($stafA)
        ->post(route('sop.store'), ['title' => 'X', 'category' => 'sop', 'body' => 'Y'])
        ->assertForbidden();

    // (g) Ops mengubah judul, menonaktifkan, riwayat tetap terbuka.
    $logAwal = ActivityLog::count();

    $this->actingAs($ops)
        ->put(route('sop.update', $sop), [
            'title' => 'Standar Espresso Baru',
            'category' => SopCategory::Sop->value,
            'body' => "Giling 18 gram.\nEkstraksi 25 detik.",
            'is_active' => '1',
        ])
        ->assertRedirect();

    expect(ActivityLog::count())->toBe($logAwal + 1)
        ->and($sop->refresh()->title)->toBe('Standar Espresso Baru');

    $this->actingAs($ops)
        ->delete(route('sop.destroy', $sop))
        ->assertRedirect(route('sop.index'));

    expect($sop->refresh()->is_active)->toBeFalse()
        ->and(SopDocument::count())->toBe(2);

    Storage::disk('local')->assertExists($resep->pdf_path);

    $this->actingAs($ops)->get(route('sop.index'))
        ->assertOk()
        ->assertDontSee('Standar Espresso Baru');

    $this->actingAs($ops)->get(route('sop.index', ['status' => 'nonaktif']))
        ->assertOk()
        ->assertSee('Standar Espresso Baru');

    $this->actingAs($stafA)->get(route('sop.show', $sop))
        ->assertOk()
        ->assertSee('Standar Espresso Baru');

    // (h) Export admin mengikuti filter.
    $semua = readXlsxRows($this->actingAs($admin)->get(route('exports.download', [
        'subject' => 'sop',
        'status' => 'semua',
    ]))->assertOk());

    expect($semua)->toHaveCount(3)
        ->and(collect($semua)->pluck(0)->all())->toContain('Standar Espresso Baru', 'Espresso Caramel');

    $hanyaResep = readXlsxRows($this->actingAs($admin)->get(route('exports.download', [
        'subject' => 'sop',
        'category' => 'resep',
    ]))->assertOk());

    expect($hanyaResep)->toHaveCount(2)
        ->and($hanyaResep[1][0])->toBe('Espresso Caramel');

    // (i) Ops mengaktifkan kembali lewat form edit.
    $this->actingAs($ops)
        ->put(route('sop.update', $sop), [
            'title' => 'Standar Espresso Baru',
            'category' => SopCategory::Sop->value,
            'body' => "Giling 18 gram.\nEkstraksi 25 detik.",
            'is_active' => '1',
        ])
        ->assertRedirect();

    expect($sop->refresh()->is_active)->toBeTrue();

    $this->actingAs($stafA)->get(route('sop.index'))
        ->assertOk()
        ->assertSee('Standar Espresso Baru');
});
