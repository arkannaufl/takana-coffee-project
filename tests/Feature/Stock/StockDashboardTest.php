<?php

use App\Enums\StockMovementType;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\BranchItemStock;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function dashBranch(): Branch
{
    return Branch::factory()->create();
}

function dashItem(string $name = 'Susu UHT', float $minStock = 5): Item
{
    return Item::factory()->create([
        'name' => $name,
        'unit' => 'liter',
        'package_qty' => 1,
        'package_price' => 20000,
        'min_stock' => $minStock,
        'is_active' => true,
    ]);
}

function dashStock(Branch $branch, Item $item, float $qty, StockMovementType $type = StockMovementType::Penerimaan): void
{
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    app(StockService::class)->record(
        $branch->id,
        $item->id,
        $type,
        $qty,
        (float) $item->unit_price,
        $item,
        $admin,
        'uji dashboard',
    );
}

function dashAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function dashPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

test('halaman stok menampilkan qty hasil penjumlahan ledger', function () {
    $branch = dashBranch();
    $item = dashItem();
    dashStock($branch, $item, 10);
    dashStock($branch, $item, 4, StockMovementType::Pemakaian);

    $response = $this->actingAs(dashAdmin())->get(route('stock.index'));

    $response->assertOk();
    $response->assertSee('Susu UHT');
    $response->assertSee('6,000');

    expect(app(StockService::class)->qtyFor($branch->id, $item->id))->toBe('6.000');
});

test('filter low hanya menampilkan barang di bawah stok minimal termasuk override cabang', function () {
    $branch = dashBranch();

    $lowItem = dashItem('Biji Arabika', 10);
    dashStock($branch, $lowItem, 3);

    $okItem = dashItem('Gula Pasir', 5);
    dashStock($branch, $okItem, 50);

    $overrideItem = dashItem('Matcha Powder', 2);
    dashStock($branch, $overrideItem, 5);
    BranchItemStock::create(['branch_id' => $branch->id, 'item_id' => $overrideItem->id, 'min_stock' => 8]);

    $response = $this->actingAs(dashAdmin())->get(route('stock.index', ['low' => 1]));

    $response->assertOk();
    $response->assertSee('Biji Arabika');
    $response->assertSee('Matcha Powder');
    $response->assertDontSee('Gula Pasir');
});

test('manager purchasing boleh membuka halaman stok dan pergerakan stok', function () {
    $branch = dashBranch();
    $item = dashItem();
    dashStock($branch, $item, 5);

    $this->actingAs(dashPurchasing())->get(route('stock.index'))->assertOk();
    $this->actingAs(dashPurchasing())->get(route('stock.movements'))->assertOk();
});

test('manager keuangan dan staf tidak boleh membuka halaman stok', function () {
    $branch = dashBranch();

    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pemakaian_stok'],
        'is_active' => true,
    ]);

    $this->actingAs($keuangan)->get(route('stock.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('stock.index'))->assertForbidden();
});

test('penyesuaian kurang melebihi stok ditolak', function () {
    $branch = dashBranch();
    $item = dashItem();
    dashStock($branch, $item, 4);

    $this->actingAs(dashPurchasing())->post(route('stock.adjustments.store'), [
        'branch_id' => $branch->id,
        'item_id' => $item->id,
        'direction' => 'kurang',
        'qty' => 5,
        'note' => 'Koreksi hasil stock opname mingguan',
    ])->assertSessionHasErrors('items');

    expect(app(StockService::class)->qtyFor($branch->id, $item->id))->toBe('4.000');
});

test('penyesuaian dengan catatan terlalu pendek ditolak', function () {
    $branch = dashBranch();
    $item = dashItem();
    dashStock($branch, $item, 4);

    $this->actingAs(dashPurchasing())->post(route('stock.adjustments.store'), [
        'branch_id' => $branch->id,
        'item_id' => $item->id,
        'direction' => 'tambah',
        'qty' => 1,
        'note' => 'koreksi',
    ])->assertSessionHasErrors('note');
});

test('penyesuaian tersimpan tercatat di ledger dan activity log', function () {
    $branch = dashBranch();
    $item = dashItem();
    dashStock($branch, $item, 4);

    $purchasing = dashPurchasing();

    $this->actingAs($purchasing)->post(route('stock.adjustments.store'), [
        'branch_id' => $branch->id,
        'item_id' => $item->id,
        'direction' => 'tambah',
        'qty' => 2,
        'note' => 'Koreksi hasil stock opname mingguan',
    ])->assertRedirect();

    $movement = StockMovement::query()->where('type', StockMovementType::Penyesuaian)->sole();

    expect((float) $movement->qty)->toBe(2.0)
        ->and($movement->note)->toBe('Koreksi hasil stock opname mingguan')
        ->and(app(StockService::class)->qtyFor($branch->id, $item->id))->toBe('6.000');

    $log = ActivityLog::query()
        ->where('subject_type', StockMovement::class)
        ->where('subject_id', $movement->id)
        ->sole();

    expect($log->action)->toBe('create')
        ->and($log->user_id)->toBe($purchasing->id);
});

test('admin tidak boleh melakukan penyesuaian stok', function () {
    $branch = dashBranch();
    $item = dashItem();
    dashStock($branch, $item, 4);

    $this->actingAs(dashAdmin())->post(route('stock.adjustments.store'), [
        'branch_id' => $branch->id,
        'item_id' => $item->id,
        'direction' => 'tambah',
        'qty' => 1,
        'note' => 'Koreksi hasil stock opname mingguan',
    ])->assertForbidden();
});

test('export stok memakai kolom agregat per cabang dan barang', function () {
    $branch = dashBranch();
    $item = dashItem();
    dashStock($branch, $item, 10);
    dashStock($branch, $item, 4, StockMovementType::Pemakaian);

    $response = $this->actingAs(dashAdmin())->get(route('exports.download', 'stocks'));
    $response->assertOk();

    $rows = readXlsxRows($response);

    expect($rows[0])->toContain('Cabang')
        ->and($rows[0])->toContain('Barang')
        ->and($rows[0])->toContain('Qty')
        ->and((float) $rows[1][2])->toBe(6.0);
});

test('export pergerakan stok hanya untuk peran laporan', function () {
    $branch = dashBranch();
    $item = dashItem();
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pemakaian_stok'],
        'is_active' => true,
    ]);
    dashStock($branch, $item, 3);

    $this->actingAs($staff)->get(route('exports.download', 'stock_movements'))->assertForbidden();

    $response = $this->actingAs(dashAdmin())->get(route('exports.download', 'stock_movements'));
    $response->assertOk();

    $rows = readXlsxRows($response);
    expect($rows[0])->toContain('Tipe')
        ->and($rows[1][1])->toBe('penerimaan');
});
