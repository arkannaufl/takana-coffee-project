<?php

use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\BranchItemStock;
use App\Models\Item;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function ledgerBranch(): Branch
{
    return Branch::factory()->create();
}

function ledgerItem(): Item
{
    return Item::factory()->create([
        'name' => 'Susu UHT',
        'unit' => 'liter',
        'package_qty' => 1,
        'package_price' => 20000,
        'min_stock' => 10,
        'is_active' => true,
    ]);
}

test('qtyFor menjumlahkan beberapa movement pada cabang dan barang yang sama', function () {
    $branch = ledgerBranch();
    $item = ledgerItem();
    $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $stock = app(StockService::class);

    $stock->record($branch->id, $item->id, StockMovementType::Penerimaan, 10, 20000, $item, $user, 'awal');
    $stock->record($branch->id, $item->id, StockMovementType::Pemakaian, 3, 20000, $item, $user, 'pemakaian');

    expect($stock->qtyFor($branch->id, $item->id))->toBe('7.000');
});

test('record menerapkan tanda negatif untuk pemakaian dan positif untuk penerimaan', function () {
    $branch = ledgerBranch();
    $item = ledgerItem();
    $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $stock = app(StockService::class);

    $in = $stock->record($branch->id, $item->id, StockMovementType::Penerimaan, 5, 20000, $item, $user);
    $out = $stock->record($branch->id, $item->id, StockMovementType::Pemakaian, 2, 20000, $item, $user);
    $transferOut = $stock->record($branch->id, $item->id, StockMovementType::TransferKeluar, 1, 20000, $item, $user);
    $transferIn = $stock->record($branch->id, $item->id, StockMovementType::TransferMasuk, 1, 20000, $item, $user);

    expect((float) $in->qty)->toBe(5.0)
        ->and((float) $out->qty)->toBe(-2.0)
        ->and((float) $transferOut->qty)->toBe(-1.0)
        ->and((float) $transferIn->qty)->toBe(1.0);
});

test('assertAvailable menolak qty melebihi sisa dan menerima qty tepat sama dengan sisa', function () {
    $branch = ledgerBranch();
    $item = ledgerItem();
    $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $stock = app(StockService::class);

    $stock->record($branch->id, $item->id, StockMovementType::Penerimaan, 4, 20000, $item, $user);

    $stock->assertAvailable($branch->id, $item->id, 4);

    expect(fn () => $stock->assertAvailable($branch->id, $item->id, 4.001))
        ->toThrow(ValidationException::class, 'Stok Susu UHT di cabang ini hanya 4.000; tidak boleh minus.');
});

test('unique cabang dan barang menolak baris branch_item_stocks ganda', function () {
    $branch = ledgerBranch();
    $item = ledgerItem();

    BranchItemStock::create(['branch_id' => $branch->id, 'item_id' => $item->id, 'min_stock' => 5]);

    expect(fn () => BranchItemStock::create(['branch_id' => $branch->id, 'item_id' => $item->id, 'min_stock' => 6]))
        ->toThrow(QueryException::class);
});

test('stok hanya boleh dilihat admin, manager purchasing, dan staf pemakaian stok', function () {
    $branch = ledgerBranch();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $stafWithMenu = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pemakaian_stok'],
        'is_active' => true,
    ]);
    $stafWithoutMenu = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['tukar_shift'],
        'is_active' => true,
    ]);

    expect(Gate::forUser($admin)->allows('stock.viewAny'))->toBeTrue()
        ->and(Gate::forUser($purchasing)->allows('stock.viewAny'))->toBeTrue()
        ->and(Gate::forUser($stafWithMenu)->allows('stock.viewAny'))->toBeTrue()
        ->and(Gate::forUser($keuangan)->allows('stock.viewAny'))->toBeFalse()
        ->and(Gate::forUser($stafWithoutMenu)->allows('stock.viewAny'))->toBeFalse();
});

test('penyesuaian stok hanya boleh dilakukan manager purchasing', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

    expect(Gate::forUser($purchasing)->allows('stock.adjust'))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('stock.adjust'))->toBeFalse()
        ->and(Gate::forUser($keuangan)->allows('stock.adjust'))->toBeFalse();
});

test('laporan stok lintas cabang hanya untuk admin dan manager purchasing', function () {
    $branch = ledgerBranch();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $stafWithMenu = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pemakaian_stok'],
        'is_active' => true,
    ]);

    expect(Gate::forUser($admin)->allows('stock.report'))->toBeTrue()
        ->and(Gate::forUser($purchasing)->allows('stock.report'))->toBeTrue()
        ->and(Gate::forUser($stafWithMenu)->allows('stock.report'))->toBeFalse();
});

test('movement menyimpan sumber morph, unit cost, dan pencatat', function () {
    $branch = ledgerBranch();
    $item = ledgerItem();
    $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $stock = app(StockService::class);

    $movement = $stock->record($branch->id, $item->id, StockMovementType::Penyesuaian, 2, 15000, $item, $user, 'koreksi fisik');

    expect($movement->source_type)->toBe($item->getMorphClass())
        ->and($movement->source_id)->toBe($item->id)
        ->and((float) $movement->unit_cost)->toBe(15000.0)
        ->and($movement->user_id)->toBe($user->id)
        ->and($movement->note)->toBe('koreksi fisik')
        ->and($movement->type)->toBe(StockMovementType::Penyesuaian);
});
