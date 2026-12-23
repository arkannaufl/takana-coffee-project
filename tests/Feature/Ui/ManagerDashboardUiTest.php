<?php

use App\Enums\PurchaseStatus;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function managerDashFixtures(): array
{
    $branch = Branch::factory()->create(['name' => 'Cabang Dashboard', 'is_active' => true]);
    $other = Branch::factory()->create(['name' => 'Cabang Lain', 'is_active' => true]);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $branch->id]);
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);

    $item = Item::factory()->create(['name' => 'Susu UHT', 'unit' => 'liter', 'min_stock' => 10]);
    // Stok cabang 4 < min 10 → menipis.
    StockMovement::create([
        'branch_id' => $branch->id,
        'item_id' => $item->id,
        'user_id' => $manager->id,
        'type' => 'penerimaan',
        'qty' => 4,
    ]);

    PurchaseRequest::create([
        'code' => 'PR-UJI-DASH',
        'submitted_at' => now(),
        'branch_id' => $branch->id,
        'requested_by' => $staff->id,
        'status' => PurchaseStatus::Menunggu,
        'needed_at' => today()->addDays(2),
        'note' => 'Uji dashboard',
    ]);

    Attendance::create([
        'user_id' => $staff->id,
        'branch_id' => $branch->id,
        'work_date' => today(),
        'status' => 'terlambat',
        'check_in_at' => now()->setTime(8, 30),
        'late_minutes' => 30,
    ]);

    return compact('branch', 'other', 'manager', 'staff', 'item');
}

it('menampilkan empat angka ringkasan manager', function () {
    $data = managerDashFixtures();

    $html = $this->actingAs($data['manager'])->get(route('manager.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-metric="low-stock"')
        ->toContain('data-metric="pending-purchases"')
        ->toContain('data-metric="attendance-today"')
        ->and($html)->toMatch('/data-metric="low-stock"[^>]*>\s*1\s*</')
        ->and($html)->toMatch('/data-metric="pending-purchases"[^>]*>\s*1\s*</')
        ->and($html)->toMatch('/data-metric="attendance-today"[^>]*>\s*1\s*</');
});

it('menyembunyikan kartu kas bila manager tidak berwenang', function () {
    $data = managerDashFixtures();

    $html = $this->actingAs($data['manager'])->get(route('manager.dashboard'))->assertOk()->getContent();

    expect($html)->not->toContain('data-metric="cash-today"');
});

it('menampilkan kartu kas read-only untuk manager keuangan', function () {
    $data = managerDashFixtures();
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'branch_id' => $data['branch']->id]);

    $html = $this->actingAs($keuangan)->get(route('manager.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-metric="cash-today"')
        ->toContain('read-only');
});

it('menampilkan pintasan kerja sesuai divisi manager', function () {
    $data = managerDashFixtures();

    $html = $this->actingAs($data['manager'])->get(route('manager.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain(route('attendance.report'))
        ->toContain(route('schedules.index'))
        ->toContain('data-shortcuts="operasional"');
});
