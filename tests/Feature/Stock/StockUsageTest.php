<?php

use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\StockUsage;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function usageBranch(): Branch
{
    return Branch::factory()->create();
}

function usageItem(string $name = 'Susu UHT'): Item
{
    return Item::factory()->create([
        'name' => $name,
        'unit' => 'liter',
        'package_qty' => 1,
        'package_price' => 20000,
        'min_stock' => 5,
        'is_active' => true,
    ]);
}

function usageStaff(Branch $branch, array $menus = ['pemakaian_stok']): User
{
    return User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => $menus,
        'is_active' => true,
    ]);
}

function seedStock(Branch $branch, Item $item, float $qty): void
{
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    app(StockService::class)->record(
        $branch->id,
        $item->id,
        StockMovementType::Penerimaan,
        $qty,
        (float) $item->unit_price,
        $item,
        $admin,
        'stok awal uji',
    );
}

test('staf dengan menu mencatat pemakaian dan stok turun tepat', function () {
    $branch = usageBranch();
    $item = usageItem();
    $other = usageItem('Gula Pasir');
    $staff = usageStaff($branch);
    seedStock($branch, $item, 10);
    seedStock($branch, $other, 8);

    $response = $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'note' => 'Pemakaian shift pagi',
        'items' => [
            ['item_id' => $item->id, 'qty' => 3],
            ['item_id' => $other->id, 'qty' => 2],
        ],
    ]);

    $response->assertRedirect();

    $usage = StockUsage::query()->sole();
    $stock = app(StockService::class);

    expect($usage->code)->toBe('SU-'.now()->format('Ym').'-001')
        ->and($usage->branch_id)->toBe($branch->id)
        ->and($usage->submitted_by)->toBe($staff->id)
        ->and($usage->items()->count())->toBe(2)
        ->and($stock->qtyFor($branch->id, $item->id))->toBe('7.000')
        ->and($stock->qtyFor($branch->id, $other->id))->toBe('6.000')
        ->and(StockMovement::query()->where('type', 'pemakaian')->count())->toBe(2);
});

test('pemakaian melebihi stok ditolak dan tidak menyimpan header maupun movement', function () {
    $branch = usageBranch();
    $item = usageItem();
    $staff = usageStaff($branch);
    seedStock($branch, $item, 2);

    $response = $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 2.5]],
    ]);

    $response->assertSessionHasErrors('items');
    expect(StockUsage::query()->count())->toBe(0)
        ->and(StockMovement::query()->where('type', 'pemakaian')->count())->toBe(0)
        ->and(app(StockService::class)->qtyFor($branch->id, $item->id))->toBe('2.000');
});

test('pemakaian kedua yang melebihi sisa ditolak setelah pemakaian pertama', function () {
    $branch = usageBranch();
    $item = usageItem();
    $staff = usageStaff($branch);
    seedStock($branch, $item, 5);

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 3]],
    ])->assertRedirect();

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 3]],
    ])->assertSessionHasErrors('items');

    expect(app(StockService::class)->qtyFor($branch->id, $item->id))->toBe('2.000')
        ->and(StockUsage::query()->count())->toBe(1);
});

test('staf tanpa menu pemakaian stok ditolak 403', function () {
    $branch = usageBranch();
    $item = usageItem();
    $staff = usageStaff($branch, ['tukar_shift']);
    seedStock($branch, $item, 5);

    $this->actingAs($staff)->get(route('staff.stock-usage.index'))->assertForbidden();
    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 1]],
    ])->assertForbidden();
});

test('tanggal pemakaian di masa depan ditolak', function () {
    $branch = usageBranch();
    $item = usageItem();
    $staff = usageStaff($branch);
    seedStock($branch, $item, 5);

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->addDay()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 1]],
    ])->assertSessionHasErrors('usage_date');
});

test('qty nol atau negatif ditolak', function () {
    $branch = usageBranch();
    $item = usageItem();
    $staff = usageStaff($branch);
    seedStock($branch, $item, 5);

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 0]],
    ])->assertSessionHasErrors('items.0.qty');

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => -2]],
    ])->assertSessionHasErrors('items.0.qty');
});

test('staf hanya melihat pemakaian cabangnya sendiri', function () {
    $branch = usageBranch();
    $otherBranch = usageBranch();
    $item = usageItem();
    $staff = usageStaff($branch);
    $otherStaff = usageStaff($otherBranch);
    seedStock($branch, $item, 10);
    seedStock($otherBranch, $item, 10);

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 1]],
    ])->assertRedirect();

    $this->actingAs($otherStaff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 2]],
    ])->assertRedirect();

    expect(StockUsage::query()->count())->toBe(2);

    $this->actingAs($staff)->get(route('staff.stock-usage.index'))->assertOk();

    $visible = StockUsage::query()->where('branch_id', $branch->id)->count();
    expect($visible)->toBe(1);

    $ownUsage = StockUsage::query()->where('branch_id', $branch->id)->sole();

    $this->actingAs($staff)->get(route('staff.stock-usage.show', $ownUsage))->assertOk();
    $this->actingAs($otherStaff)->get(route('staff.stock-usage.show', $ownUsage))->assertForbidden();
});

test('export pemakaian stok memuat kode dan subtotal', function () {
    $branch = usageBranch();
    $item = usageItem();
    $staff = usageStaff($branch);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    seedStock($branch, $item, 10);

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 2]],
    ])->assertRedirect();

    $response = $this->actingAs($admin)->get(route('exports.download', 'stock_usages'));
    $response->assertOk();

    $rows = readXlsxRows($response);
    expect($rows[0])->toContain('Kode')
        ->and($rows[0])->toContain('Subtotal')
        ->and($rows[1][0])->toBe('SU-'.now()->format('Ym').'-001')
        ->and((float) $rows[1][6])->toBe(40000.0);
});

test('staf tanpa menu pemakaian stok tidak boleh export pemakaian', function () {
    $branch = usageBranch();
    $staff = usageStaff($branch, ['tukar_shift']);

    $this->actingAs($staff)->get(route('exports.download', 'stock_usages'))->assertForbidden();
});

test('halaman form dan detail pemakaian dapat dirender', function () {
    $branch = usageBranch();
    $item = usageItem();
    $staff = usageStaff($branch);
    seedStock($branch, $item, 10);

    $this->actingAs($staff)->get(route('staff.stock-usage.index'))->assertOk()
        ->assertSee('data-modal="pemakaian-modal"', false);

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 1]],
    ])->assertRedirect();

    $usage = StockUsage::query()->sole();

    $this->actingAs($staff)->get(route('staff.stock-usage.show', $usage))->assertOk();
});

test('halaman pemakaian menampilkan filter cabang bagi purchasing', function () {
    $branch = usageBranch();
    $otherBranch = usageBranch();
    $item = usageItem();
    $staff = usageStaff($branch);
    seedStock($branch, $item, 10);
    seedStock($otherBranch, $item, 10);

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 1]],
    ])->assertRedirect();

    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);

    $response = $this->actingAs($purchasing)->get(route('staff.stock-usage.index'));

    $response->assertOk();
    $response->assertSee('name="branch_id"', false);
    $response->assertSee($otherBranch->name);

    // Cabang tujuan filter belum punya pemakaian, jadi tabel kosong walau nama cabang tetap muncul di dropdown.
    $filtered = $this->actingAs($purchasing)->get(route('staff.stock-usage.index', ['branch_id' => $otherBranch->id]));
    $filtered->assertOk();
    $filtered->assertSee('Belum ada pemakaian stok.')
        ->assertDontSee('SU-');
});
