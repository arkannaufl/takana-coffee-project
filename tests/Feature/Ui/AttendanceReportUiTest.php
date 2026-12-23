<?php

use App\Models\Attachment;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function rekapUiFixtures(): array
{
    $branchA = Branch::factory()->create(['name' => 'Cabang Alpha', 'is_active' => true]);
    $branchB = Branch::factory()->create(['name' => 'Cabang Beta', 'is_active' => true]);

    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $branchA->id]);

    $stafA = User::factory()->create(['role' => 'staf', 'branch_id' => $branchA->id, 'name' => 'Andi Pratama']);
    $stafB = User::factory()->create(['role' => 'staf', 'branch_id' => $branchB->id, 'name' => 'Bunga Lestari']);

    $attachment = Attachment::create([
        'attachable_type' => User::class,
        'attachable_id' => $stafA->id,
        'path' => 'attendance/selfie-uji.jpg',
        'kind' => 'selfie',
        'uploaded_by' => $stafA->id,
    ]);

    Attendance::create([
        'user_id' => $stafA->id, 'branch_id' => $branchA->id, 'work_date' => today()->subDay(),
        'status' => 'hadir', 'check_in_at' => now()->subDay()->setTime(8, 2), 'check_out_at' => now()->subDay()->setTime(16, 1),
        'check_in_attachment_id' => $attachment->id,
    ]);
    Attendance::create([
        'user_id' => $stafA->id, 'branch_id' => $branchA->id, 'work_date' => today()->subDays(2),
        'status' => 'hadir', 'check_in_at' => now()->subDays(2)->setTime(8, 0), 'check_out_at' => now()->subDays(2)->setTime(16, 0),
    ]);
    Attendance::create([
        'user_id' => $stafB->id, 'branch_id' => $branchB->id, 'work_date' => today()->subDay(),
        'status' => 'terlambat', 'check_in_at' => now()->subDay()->setTime(8, 45), 'late_minutes' => 45,
    ]);
    Attendance::create([
        'user_id' => $stafB->id, 'branch_id' => $branchB->id, 'work_date' => today()->subDays(3),
        'status' => 'alpha',
    ]);

    return compact('branchA', 'branchB', 'manager', 'stafA', 'stafB', 'attachment');
}

it('menampilkan ringkasan hadir, terlambat, dan alpha sesuai data', function () {
    $data = rekapUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('attendance.report'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-summary="hadir"')
        ->toContain('data-summary="terlambat"')
        ->toContain('data-summary="alpha"')
        ->and($html)->toMatch('/data-summary="hadir"[^>]*>\s*2\s*</')
        ->and($html)->toMatch('/data-summary="terlambat"[^>]*>\s*1\s*</')
        ->and($html)->toMatch('/data-summary="alpha"[^>]*>\s*1\s*</');
});

it('memfilter tabel dan ringkasan berdasarkan status', function () {
    $data = rekapUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('attendance.report', ['status' => 'terlambat']))->assertOk()->getContent();

    expect($html)
        ->toContain('Bunga Lestari')
        ->not->toContain('Andi Pratama')
        ->and($html)->toMatch('/data-summary="hadir"[^>]*>\s*0\s*</')
        ->and($html)->toMatch('/data-summary="terlambat"[^>]*>\s*1\s*</');
});

it('memfilter tabel berdasarkan cabang', function () {
    $data = rekapUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('attendance.report', ['branch_id' => $data['branchB']->id]))->assertOk()->getContent();

    expect($html)
        ->toContain('Bunga Lestari')
        ->not->toContain('Andi Pratama');
});

it('menautkan selfie lewat signed URL dan memberi penanda bila tidak ada', function () {
    $data = rekapUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('attendance.report'))->assertOk()->getContent();

    expect($html)
        ->toContain('files/'.$data['attachment']->id.'?')
        ->toContain('signature=')
        ->toContain('data-selfie="empty"');
});

it('menyediakan tombol ekspor dan filter tanggal', function () {
    $data = rekapUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('attendance.report'))->assertOk()->getContent();

    expect($html)
        ->toContain(route('exports.download', 'attendances'))
        ->toContain('name="from"')
        ->toContain('name="to"')
        ->toContain(__('ui.common.filter'));
});

it('menampilkan keadaan kosong saat filter tidak menemukan data', function () {
    $data = rekapUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('attendance.report', ['from' => today()->addMonth()->toDateString()]))->assertOk()->getContent();

    expect($html)->toContain(__('ui.attendance.empty'));
});
