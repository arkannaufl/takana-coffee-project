<?php

use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\StockTransfer;
use App\Models\StockUsage;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pgdItem(int $n): Item
{
    return Item::factory()->create([
        'name' => 'Bahan '.$n,
        'unit' => 'liter',
        'package_qty' => 1,
        'package_price' => 20000,
        'min_stock' => 1,
        'is_active' => true,
    ]);
}

function pgdSeed(Branch $branch, Item $item, float $qty, User $by): void
{
    app(StockService::class)->record(
        $branch->id,
        $item->id,
        StockMovementType::Penerimaan,
        $qty,
        (float) $item->unit_price,
        $item,
        $by,
        'Seed uji',
    );
}

it('memecah rincian transfer per halaman', function () {
    $asal = Branch::factory()->create(['name' => 'Rawamangun']);
    $tujuan = Branch::factory()->create(['name' => 'Tebet']);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);

    $baris = [];
    foreach (range(1, 12) as $n) {
        $item = pgdItem($n);
        pgdSeed($asal, $item, 10, $admin);
        $baris[] = ['item_id' => $item->id, 'qty' => 1];
    }

    $this->actingAs($purchasing)->post(route('transfers.store'), [
        'from_branch_id' => $asal->id,
        'to_branch_id' => $tujuan->id,
        'note' => 'Kirim 12 bahan',
        'items' => $baris,
    ])->assertRedirect();

    $transfer = StockTransfer::query()->sole();

    $this->actingAs($purchasing)->get(route('transfers.show', $transfer))
        ->assertOk()
        ->assertSee('aria-label="Navigasi halaman tabel"', false)
        ->assertViewHas('items', fn ($items) => $items->total() === 12 && $items->count() === 10 && $items->lastPage() === 2);
});

it('memecah rincian pemakaian stok per halaman', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pemakaian_stok'],
        'is_active' => true,
    ]);

    $baris = [];
    foreach (range(1, 12) as $n) {
        $item = pgdItem($n);
        pgdSeed($branch, $item, 10, $admin);
        $baris[] = ['item_id' => $item->id, 'qty' => 1];
    }

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'note' => 'Pemakaian 12 bahan',
        'items' => $baris,
    ])->assertRedirect();

    $usage = StockUsage::query()->sole();

    $this->actingAs($staff)->get(route('staff.stock-usage.show', $usage))
        ->assertOk()
        ->assertSee('aria-label="Navigasi halaman tabel"', false)
        ->assertViewHas('items', fn ($items) => $items->total() === 12 && $items->count() === 10 && $items->lastPage() === 2);
});

it('memecah rincian pengajuan pembelian tanpa memotong formulir keputusan', function () {
    $branch = Branch::factory()->create();
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pengajuan_pembelian'],
        'is_active' => true,
    ]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);

    $baris = [];
    foreach (range(1, 12) as $n) {
        $item = pgdItem($n);
        $baris[] = ['item_id' => $item->id, 'qty_requested' => 2];
    }

    $this->actingAs($staff)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(3)->toDateString(),
        'note' => 'Pengajuan 12 bahan',
        'items' => $baris,
    ])->assertRedirect();

    $purchase = PurchaseRequest::query()->sole();

    $html = $this->actingAs($purchasing)->get(route('purchases.show', $purchase))
        ->assertOk()
        ->assertSee('aria-label="Navigasi halaman tabel"', false)
        ->assertViewHas('items', fn ($items) => $items->total() === 12 && $items->count() === 10 && $items->lastPage() === 2)
        ->getContent();

    // Formulir keputusan tetap memuat seluruh baris, bukan hanya baris terlihat.
    expect(substr_count($html, 'name="items['))->toBe(24);
});
