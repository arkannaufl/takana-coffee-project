<?php

use App\Enums\StaffMenu;
use App\Models\Branch;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function purchaseUiFixtures(): array
{
    $branch = Branch::factory()->create(['name' => 'Cabang Beli', 'is_active' => true]);
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => [StaffMenu::PengajuanPembelian->value],
    ]);
    $purchasing = User::factory()->create([
        'role' => 'manager',
        'division' => 'purchasing',
        'branch_id' => $branch->id,
    ]);

    $item = Item::factory()->create(['name' => 'Susu UHT', 'unit' => 'liter']);

    $pending = PurchaseRequest::create([
        'code' => 'PR-UJI-001',
        'branch_id' => $branch->id,
        'requested_by' => $staff->id,
        'status' => 'menunggu',
        'total_requested' => 360000,
        'total_approved' => 0,
        'needed_at' => today()->addWeek(),
        'submitted_at' => now(),
    ]);

    PurchaseRequestItem::create([
        'purchase_request_id' => $pending->id,
        'item_id' => $item->id,
        'qty_requested' => 2,
        'qty_approved' => 0,
        'qty_received' => 0,
        'unit_price' => 180000,
        'subtotal' => 360000,
    ]);

    $approved = PurchaseRequest::create([
        'code' => 'PR-UJI-002',
        'branch_id' => $branch->id,
        'requested_by' => $staff->id,
        'status' => 'disetujui',
        'total_requested' => 180000,
        'total_approved' => 180000,
        'needed_at' => today()->addWeek(),
        'submitted_at' => now()->subDay(),
    ]);

    PurchaseRequestItem::create([
        'purchase_request_id' => $approved->id,
        'item_id' => $item->id,
        'qty_requested' => 1,
        'qty_approved' => 1,
        'qty_received' => 0,
        'unit_price' => 180000,
        'subtotal' => 180000,
    ]);

    return compact('branch', 'staff', 'purchasing', 'item', 'pending', 'approved');
}

it('menampilkan kartu metrik dan tab status pada daftar pengajuan', function () {
    $data = purchaseUiFixtures();

    $html = $this->actingAs($data['purchasing'])->get(route('staff.purchase-requests.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="purchase-metrics"')
        ->toContain('data-metric="pending"')
        ->toContain('data-metric="pending-amount"')
        ->toContain('data-metric="approved"')
        ->toContain('data-metric="partially-approved"')
        ->toContain('data-metric="rejected"')
        ->toContain('PR-UJI-001')
        ->toContain('PR-UJI-002');
});

it('menyaring pengajuan berdasarkan status lewat filter dropdown', function () {
    $data = purchaseUiFixtures();

    $html = $this->actingAs($data['purchasing'])
        ->get(route('purchases.index', ['status' => 'disetujui']))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('name="status"')
        ->toContain('PR-UJI-002')
        ->not->toContain('PR-UJI-001');
});

it('tidak lagi menyediakan tab status di daftar pengajuan', function () {
    $data = purchaseUiFixtures();

    $html = $this->actingAs($data['purchasing'])->get(route('staff.purchase-requests.index'))->assertOk()->getContent();

    expect($html)->not->toContain('data-tab=');
});

it('menampilkan detail pengajuan dengan tabel qty disetujui dan panel keputusan', function () {
    $data = purchaseUiFixtures();

    $html = $this->actingAs($data['purchasing'])
        ->get(route('purchases.show', $data['pending']))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('data-card="purchase-summary"')
        ->toContain('data-table="purchase-items"')
        ->toContain('Susu UHT')
        ->toContain('data-decision-panel')
        ->toContain('name="action"')
        ->toContain('name="reason"');
});

it('menyembunyikan panel keputusan bagi staf pemohon', function () {
    $data = purchaseUiFixtures();

    $html = $this->actingAs($data['staff'])
        ->get(route('staff.purchase-requests.show', $data['pending']))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('PR-UJI-001')->not->toContain('data-decision-panel');
});

it('menampilkan modal pengajuan dengan baris barang dinamis', function () {
    $data = purchaseUiFixtures();

    $html = $this->actingAs($data['staff'])->get(route('staff.purchase-requests.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('name="branch_id"')
        ->toContain('name="needed_at"')
        ->toContain('Tambah barang')
        ->toContain('Susu UHT');
});
