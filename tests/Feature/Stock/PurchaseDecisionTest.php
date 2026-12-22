<?php

use App\Enums\PurchaseStatus;
use App\Models\Branch;
use App\Models\Item;
use App\Models\PurchaseDecision;
use App\Models\PurchaseRequest;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pdBranch(): Branch
{
    return Branch::factory()->create();
}

function pdItem(float $unitPrice = 200000, string $name = 'Susu UHT'): Item
{
    return Item::factory()->create([
        'name' => $name,
        'unit' => 'liter',
        'package_qty' => 1,
        'package_price' => $unitPrice,
        'min_stock' => 1,
        'is_active' => true,
    ]);
}

function pdAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function pdPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

function pdRequest(Branch $branch, Item $item, float $qty): PurchaseRequest
{
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pengajuan_pembelian'],
        'is_active' => true,
    ]);

    test()->actingAs($staff)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(2)->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => $qty]],
    ])->assertRedirect();

    return PurchaseRequest::query()->latest('id')->firstOrFail();
}

test('admin menyetujui penuh pengajuan di atas threshold', function () {
    $branch = pdBranch();
    $item = pdItem(200000);
    $purchase = pdRequest($branch, $item, 6);

    expect((float) $purchase->total_requested)->toBe(1200000.0);

    $row = $purchase->items()->sole();

    $this->actingAs(pdAdmin())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => 6]],
    ])->assertRedirect();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Disetujui)
        ->and((float) $purchase->total_approved)->toBe(1200000.0)
        ->and((float) $row->fresh()->qty_approved)->toBe(6.0)
        ->and(PurchaseDecision::query()->count())->toBe(1);
});

test('manager purchasing ditolak pada pengajuan yang mencapai threshold', function () {
    $branch = pdBranch();
    $item = pdItem(200000);
    $purchase = pdRequest($branch, $item, 5);
    $row = $purchase->items()->sole();

    expect((float) $purchase->total_requested)->toBe(1000000.0);

    $this->actingAs(pdPurchasing())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => 5]],
    ])->assertForbidden();

    expect($purchase->fresh()->status)->toBe(PurchaseStatus::Menunggu)
        ->and(PurchaseDecision::query()->count())->toBe(0);
});

test('manager purchasing menyetujui pengajuan di bawah threshold', function () {
    $branch = pdBranch();
    $item = pdItem(199999.99);
    $purchase = pdRequest($branch, $item, 5);
    $row = $purchase->items()->sole();

    expect((float) $purchase->total_requested)->toBe(999999.95);

    $this->actingAs(pdPurchasing())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => 5]],
    ])->assertRedirect();

    expect($purchase->fresh()->status)->toBe(PurchaseStatus::Disetujui);
});

test('admin ditolak pada pengajuan di bawah threshold', function () {
    $branch = pdBranch();
    $item = pdItem(200000);
    $purchase = pdRequest($branch, $item, 2);
    $row = $purchase->items()->sole();

    $this->actingAs(pdAdmin())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => 2]],
    ])->assertForbidden();

    expect(PurchaseDecision::query()->count())->toBe(0);
});

test('keputusan sebagian tanpa alasan ditolak', function () {
    $branch = pdBranch();
    $item = pdItem(200000);
    $purchase = pdRequest($branch, $item, 2);
    $row = $purchase->items()->sole();

    $this->actingAs(pdPurchasing())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju_sebagian',
        'items' => [['id' => $row->id, 'qty_approved' => 1]],
    ])->assertSessionHasErrors('reason');

    expect($purchase->fresh()->status)->toBe(PurchaseStatus::Menunggu)
        ->and(PurchaseDecision::query()->count())->toBe(0);
});

test('keputusan sebagian dengan semua qty nol menjadi ditolak', function () {
    $branch = pdBranch();
    $item = pdItem(200000);
    $purchase = pdRequest($branch, $item, 2);
    $row = $purchase->items()->sole();

    $this->actingAs(pdPurchasing())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju_sebagian',
        'reason' => 'Anggaran bulan ini tidak mencukupi',
        'items' => [['id' => $row->id, 'qty_approved' => 0]],
    ])->assertRedirect();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Ditolak)
        ->and((float) $purchase->total_approved)->toBe(0.0);
});

test('qty disetujui melebihi qty diajukan ditolak', function () {
    $branch = pdBranch();
    $item = pdItem(200000);
    $purchase = pdRequest($branch, $item, 2);
    $row = $purchase->items()->sole();

    $this->actingAs(pdPurchasing())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => 3]],
    ])->assertSessionHasErrors('items.0.qty_approved');

    expect($purchase->fresh()->status)->toBe(PurchaseStatus::Menunggu);
});

test('keputusan kedua ditolak dan riwayat keputusan tetap satu baris', function () {
    $branch = pdBranch();
    $item = pdItem(200000);
    $purchase = pdRequest($branch, $item, 2);
    $row = $purchase->items()->sole();

    $purchasing = pdPurchasing();

    $this->actingAs($purchasing)->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => 2]],
    ])->assertRedirect();

    $this->actingAs($purchasing)->post(route('purchases.decide', $purchase), [
        'action' => 'tolak',
        'reason' => 'Pembatalan setelah keputusan pertama',
        'items' => [['id' => $row->id, 'qty_approved' => 0]],
    ])->assertSessionHasErrors('action');

    expect(PurchaseDecision::query()->count())->toBe(1)
        ->and($purchase->fresh()->status)->toBe(PurchaseStatus::Disetujui);
});

test('keputusan tidak menggerakkan stok', function () {
    $branch = pdBranch();
    $item = pdItem(200000);
    $purchase = pdRequest($branch, $item, 2);
    $row = $purchase->items()->sole();

    $this->actingAs(pdPurchasing())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => 2]],
    ])->assertRedirect();

    expect(StockMovement::query()->count())->toBe(0);
});

test('model keputusan menolak perubahan dan penghapusan', function () {
    $branch = pdBranch();
    $item = pdItem(200000);
    $purchase = pdRequest($branch, $item, 1);
    $row = $purchase->items()->sole();

    $this->actingAs(pdPurchasing())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => 1]],
    ])->assertRedirect();

    $decision = PurchaseDecision::query()->sole();

    expect(fn () => $decision->update(['reason' => 'diubah']))->toThrow(RuntimeException::class)
        ->and(fn () => $decision->delete())->toThrow(RuntimeException::class);
});

test('halaman detail pengajuan menampilkan form keputusan untuk purchasing', function () {
    $branch = pdBranch();
    $item = pdItem(200000);
    $purchase = pdRequest($branch, $item, 2);

    $response = $this->actingAs(pdPurchasing())->get(route('purchases.show', $purchase));

    $response->assertOk();
    $response->assertSee('Putuskan Pengajuan');
});
