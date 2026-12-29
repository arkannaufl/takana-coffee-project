<?php

use App\Enums\AttachmentKind;
use App\Models\Attachment;
use App\Models\Branch;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

test('gambar disimpan privat dengan lebar maksimum', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $attachment = app(AttachmentService::class)->store(
        UploadedFile::fake()->image('nota.jpg', 3000, 2000),
        $branch,
        AttachmentKind::Nota,
        $admin,
    );

    Storage::disk('local')->assertExists($attachment->path);
    expect($attachment->kind)->toBe(AttachmentKind::Nota)
        ->and($attachment->uploaded_by)->toBe($admin->id);
});

test('retensi selfie presensi dan bukti barang dipisah', function () {
    $branch = Branch::factory()->create();
    $service = app(AttachmentService::class);

    $selfieLama = $service->store(UploadedFile::fake()->image('selfie.jpg'), $branch, AttachmentKind::Selfie);
    $selfieBaru = $service->store(UploadedFile::fake()->image('selfie2.jpg'), $branch, AttachmentKind::Selfie);
    $barangTigaBulan = $service->store(UploadedFile::fake()->image('nota.jpg'), $branch, AttachmentKind::Nota);
    $barangLama = $service->store(UploadedFile::fake()->image('barang.jpg'), $branch, AttachmentKind::FotoBarang);

    $selfieLama->forceFill(['created_at' => now()->subMonths(3)])->save();
    $barangTigaBulan->forceFill(['created_at' => now()->subMonths(3)])->save();
    $barangLama->forceFill(['created_at' => now()->subMonths(13)])->save();

    $deleted = $service->purgeExpired();

    expect($deleted)->toBe(2)
        ->and(Attachment::find($selfieLama->id))->toBeNull()
        ->and(Attachment::find($barangLama->id))->toBeNull()
        ->and(Attachment::find($selfieBaru->id))->not->toBeNull()
        ->and(Attachment::find($barangTigaBulan->id))->not->toBeNull();
});

test('berkas tidak bisa diunduh tanpa tanda tangan sah', function () {
    $pemilik = User::factory()->create(['role' => 'staf']);
    $attachment = app(AttachmentService::class)->store(
        UploadedFile::fake()->image('c.jpg'),
        Branch::factory()->create(),
        AttachmentKind::Selfie,
        $pemilik,
    );

    $this->actingAs($pemilik)->get("/files/{$attachment->id}")->assertForbidden();
    $this->actingAs($pemilik)->get($attachment->url())->assertOk();
    $this->actingAs(User::factory()->create(['role' => 'staf']))->get($attachment->url())->assertForbidden();
});

test('service menolak berkas yang bukan gambar', function () {
    $file = UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf');

    expect(fn () => app(AttachmentService::class)->store($file, Branch::factory()->create(), AttachmentKind::Nota))
        ->toThrow(Throwable::class);
});
