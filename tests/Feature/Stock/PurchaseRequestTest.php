<?php

use App\Enums\PurchaseStatus;
use App\Models\Branch;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function prBranch(): Branch
{
    return Branch::factory()->create();
}

function prItem(string $name, float $packagePrice, float $packageQty = 1): Item
{
    return Item::factory()->create([
        'name' => $name,
        'unit' => 'liter',
        'package_qty' => $packageQty,
        'package_price' => $packagePrice,
        'min_stock' => 1,
        'is_active' => true,
    ]);
}

function prStaff(Branch $branch, array $menus = ['pengajuan_pembelian']): User
{
    return User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => $menus,
        'is_active' => true,
    ]);
}

function prPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

test('staf dengan menu membuat pengajuan dan harga satuan terkunci saat pengajuan', function () {
    $branch = prBranch();
    $susu = prItem('Susu UHT', 240000, 12);
    $gula = prItem('Gula Pasir', 18000, 1);
    $staff = prStaff($branch);

    $response = $this->actingAs($staff)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(3)->toDateString(),
        'note' => 'Stok menjelang akhir bulan',
        'items' => [
            ['item_id' => $susu->id, 'qty_requested' => 24],
            ['item_id' => $gula->id, 'qty_requested' => 10],
        ],
    ]);

    $response->assertRedirect();

    $purchase = PurchaseRequest::query()->sole();

    expect($purchase->code)->toBe('PR-'.now()->format('Ym').'-001')
        ->and($purchase->status)->toBe(PurchaseStatus::Menunggu)
        ->and($purchase->branch_id)->toBe($branch->id)
        ->and($purchase->requested_by)->toBe($staff->id)
        ->and($purchase->submitted_at)->not->toBeNull()
        ->and((float) $purchase->total_requested)->toBe(660000.0)
        ->and($purchase->items()->count())->toBe(2);

    $row = $purchase->items()->where('item_id', $susu->id)->sole();

    expect((float) $row->unit_price)->toBe(20000.0)
        ->and((float) $row->qty_requested)->toBe(24.0)
        ->and((float) $row->subtotal)->toBe(480000.0)
        ->and((float) $row->qty_approved)->toBe(0.0);

    $susu->update(['package_price' => 360000]);

    expect((float) $row->fresh()->unit_price)->toBe(20000.0);
});

test('pengajuan kedua pada bulan yang sama mendapat nomor urut berikutnya', function () {
    $branch = prBranch();
    $item = prItem('Susu UHT', 20000);
    $staff = prStaff($branch);

    foreach ([1, 2] as $ignored) {
        $this->actingAs($staff)->post(route('staff.purchase-requests.store'), [
            'branch_id' => $branch->id,
            'needed_at' => now()->addDays(2)->toDateString(),
            'items' => [['item_id' => $item->id, 'qty_requested' => 1]],
        ])->assertRedirect();
    }

    $codes = PurchaseRequest::query()->orderBy('id')->pluck('code')->all();

    expect($codes)->toBe([
        'PR-'.now()->format('Ym').'-001',
        'PR-'.now()->format('Ym').'-002',
    ]);
});

test('staf tanpa menu pengajuan pembelian ditolak', function () {
    $branch = prBranch();
    $item = prItem('Susu UHT', 20000);
    $staff = prStaff($branch, ['pemakaian_stok']);

    $this->actingAs($staff)->get(route('staff.purchase-requests.index'))->assertForbidden();
    $this->actingAs($staff)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(2)->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => 1]],
    ])->assertForbidden();
});

test('tanggal kebutuhan di masa lalu ditolak', function () {
    $branch = prBranch();
    $item = prItem('Susu UHT', 20000);
    $staff = prStaff($branch);

    $this->actingAs($staff)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->subDay()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => 1]],
    ])->assertSessionHasErrors('needed_at');

    expect(PurchaseRequest::query()->count())->toBe(0);
});

test('qty pengajuan nol ditolak', function () {
    $branch = prBranch();
    $item = prItem('Susu UHT', 20000);
    $staff = prStaff($branch);

    $this->actingAs($staff)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(2)->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => 0]],
    ])->assertSessionHasErrors('items.0.qty_requested');

    expect(PurchaseRequest::query()->count())->toBe(0);
});

test('staf hanya melihat pengajuannya sendiri sedangkan purchasing melihat semua', function () {
    $branch = prBranch();
    $item = prItem('Susu UHT', 20000);
    $staffA = prStaff($branch);
    $staffB = prStaff($branch);

    $this->actingAs($staffA)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(2)->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => 2]],
    ])->assertRedirect();

    $this->actingAs($staffB)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(2)->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => 5]],
    ])->assertRedirect();

    $requests = PurchaseRequest::query()->orderBy('id')->get();
    $mine = $requests->firstWhere('requested_by', $staffA->id);
    $theirs = $requests->firstWhere('requested_by', $staffB->id);

    $this->actingAs($staffA)->get(route('staff.purchase-requests.index'))->assertOk();
    $this->actingAs($staffA)->get(route('staff.purchase-requests.show', $mine))->assertOk();
    $this->actingAs($staffA)->get(route('staff.purchase-requests.show', $theirs))->assertForbidden();

    $this->actingAs(prPurchasing())->get(route('purchases.index'))->assertOk();
    $this->actingAs(prPurchasing())->get(route('purchases.show', $theirs))->assertOk();
});

test('modal pengajuan dapat dirender di daftar', function () {
    $branch = prBranch();
    prItem('Susu UHT', 20000);
    $staff = prStaff($branch);

    $this->actingAs($staff)->get(route('staff.purchase-requests.index'))->assertOk()
        ->assertSee('data-modal="beli-modal"', false)
        ->assertSee('Susu UHT');
});

test('export pengajuan pembelian memuat kode dan total', function () {
    $branch = prBranch();
    $item = prItem('Susu UHT', 20000);
    $staff = prStaff($branch);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($staff)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(2)->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => 3]],
    ])->assertRedirect();

    $this->actingAs($staff)->get(route('exports.download', 'purchase_requests'))->assertForbidden();

    $response = $this->actingAs($admin)->get(route('exports.download', 'purchase_requests'));
    $response->assertOk();

    $rows = readXlsxRows($response);

    expect($rows[0])->toContain('Kode')
        ->and($rows[0])->toContain('Total Diajukan')
        ->and($rows[1][0])->toBe('PR-'.now()->format('Ym').'-001')
        ->and((float) $rows[1][7])->toBe(60000.0);
});
