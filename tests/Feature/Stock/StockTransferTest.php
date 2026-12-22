<?php

use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Models\Branch;
use App\Models\CashTransaction;
use App\Models\Item;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function trBranch(string $name): Branch
{
    return Branch::factory()->create(['name' => $name]);
}

function trItem(float $unitPrice = 100000): Item
{
    return Item::factory()->create([
        'name' => 'Susu UHT',
        'unit' => 'liter',
        'package_qty' => 1,
        'package_price' => $unitPrice,
        'min_stock' => 1,
        'is_active' => true,
    ]);
}

function trPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

function trAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

/**
 * Isi stok cabang lewat jalur sah (penerimaan) supaya ledger konsisten.
 */
function trSeed(Branch $branch, Item $item, float $qty, ?User $by = null): void
{
    $by ??= trAdmin();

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

function trSubmit(User $actor, Branch $from, Branch $to, Item $item, float $qty): StockTransfer
{
    test()->actingAs($actor)->post(route('transfers.store'), [
        'from_branch_id' => $from->id,
        'to_branch_id' => $to->id,
        'note' => 'Kirim susu',
        'items' => [['item_id' => $item->id, 'qty' => $qty]],
    ])->assertRedirect();

    return StockTransfer::query()->latest('id')->firstOrFail();
}

test('pengajuan transfer menyimpan total value dan tidak mengubah stok', function () {
    $from = trBranch('Rawamangun');
    $to = trBranch('Tebet');
    $item = trItem(100000);
    trSeed($from, $item, 10);

    $transfer = trSubmit(trPurchasing(), $from, $to, $item, 4);

    expect($transfer->status)->toBe(StockTransferStatus::Menunggu)
        ->and((float) $transfer->total_value)->toBe(400000.0)
        ->and($transfer->code)->toStartWith('TR-')
        ->and(app(StockService::class)->qtyFor($from->id, $item->id))->toBe('10.000')
        ->and(app(StockService::class)->qtyFor($to->id, $item->id))->toBe('0.000');
});

test('keputusan transfer tidak mengubah stok dan tidak membuat kas', function () {
    $from = trBranch('Rawamangun');
    $to = trBranch('Tebet');
    $item = trItem(100000);
    trSeed($from, $item, 10);

    $transfer = trSubmit(trPurchasing(), $from, $to, $item, 4);

    $this->actingAs(trPurchasing())
        ->post(route('transfers.decide', $transfer), ['decision' => 'setuju'])
        ->assertRedirect();

    expect($transfer->fresh()->status)->toBe(StockTransferStatus::Disetujui)
        ->and(app(StockService::class)->qtyFor($from->id, $item->id))->toBe('10.000')
        ->and(app(StockService::class)->qtyFor($to->id, $item->id))->toBe('0.000')
        ->and(CashTransaction::query()->count())->toBe(0);
});

test('penerimaan transfer memindahkan stok dan tidak membuat kas', function () {
    $from = trBranch('Rawamangun');
    $to = trBranch('Tebet');
    $item = trItem(100000);
    trSeed($from, $item, 10);

    $transfer = trSubmit(trPurchasing(), $from, $to, $item, 4);

    $this->actingAs(trPurchasing())
        ->post(route('transfers.decide', $transfer), ['decision' => 'setuju'])
        ->assertRedirect();

    $this->actingAs(trPurchasing())
        ->post(route('transfers.receive', $transfer))
        ->assertRedirect();

    expect(app(StockService::class)->qtyFor($from->id, $item->id))->toBe('6.000')
        ->and(app(StockService::class)->qtyFor($to->id, $item->id))->toBe('4.000')
        ->and($transfer->fresh()->status)->toBe(StockTransferStatus::Diterima)
        ->and($transfer->fresh()->received_at)->not->toBeNull()
        ->and(CashTransaction::query()->count())->toBe(0);
});

test('transfer di bawah threshold diputuskan manager purchasing', function () {
    $from = trBranch('Rawamangun');
    $to = trBranch('Tebet');
    $item = trItem(100000);
    trSeed($from, $item, 20);

    $transfer = trSubmit(trPurchasing(), $from, $to, $item, 5);

    expect((float) $transfer->total_value)->toBe(500000.0);

    $this->actingAs(trPurchasing())
        ->post(route('transfers.decide', $transfer), ['decision' => 'setuju'])
        ->assertRedirect();

    expect($transfer->fresh()->status)->toBe(StockTransferStatus::Disetujui);
});

test('transfer mencapai threshold tidak boleh diputuskan manager purchasing', function () {
    $from = trBranch('Rawamangun');
    $to = trBranch('Tebet');
    $item = trItem(100000);
    trSeed($from, $item, 20);

    $transfer = trSubmit(trPurchasing(), $from, $to, $item, 10);

    expect((float) $transfer->total_value)->toBe(1000000.0);

    $this->actingAs(trPurchasing())
        ->post(route('transfers.decide', $transfer), ['decision' => 'setuju'])
        ->assertForbidden();

    expect($transfer->fresh()->status)->toBe(StockTransferStatus::Menunggu);
});

test('transfer mencapai threshold diputuskan admin', function () {
    $from = trBranch('Rawamangun');
    $to = trBranch('Tebet');
    $item = trItem(100000);
    trSeed($from, $item, 20);

    $transfer = trSubmit(trPurchasing(), $from, $to, $item, 10);

    $this->actingAs(trAdmin())
        ->post(route('transfers.decide', $transfer), ['decision' => 'setuju'])
        ->assertRedirect();

    expect($transfer->fresh()->status)->toBe(StockTransferStatus::Disetujui);
});

test('transfer dengan cabang asal sama dengan tujuan ditolak', function () {
    $branch = trBranch('Rawamangun');
    $item = trItem(100000);
    trSeed($branch, $item, 10);

    $this->actingAs(trPurchasing())->post(route('transfers.store'), [
        'from_branch_id' => $branch->id,
        'to_branch_id' => $branch->id,
        'items' => [['item_id' => $item->id, 'qty' => 2]],
    ])->assertSessionHasErrors('to_branch_id');

    expect(StockTransfer::query()->count())->toBe(0);
});

test('stok asal habis setelah approve membuat penerimaan ditolak tanpa minus', function () {
    $from = trBranch('Rawamangun');
    $to = trBranch('Tebet');
    $item = trItem(100000);
    trSeed($from, $item, 10);

    $transfer = trSubmit(trPurchasing(), $from, $to, $item, 6);

    $this->actingAs(trPurchasing())
        ->post(route('transfers.decide', $transfer), ['decision' => 'setuju'])
        ->assertRedirect();

    // Pemakaian lain menghabiskan stok asal sebelum transfer diterima.
    app(StockService::class)->record(
        $from->id,
        $item->id,
        StockMovementType::Pemakaian,
        8,
        (float) $item->unit_price,
        $item,
        trAdmin(),
        'Pemakaian setelah approve',
    );

    $this->actingAs(trPurchasing())
        ->post(route('transfers.receive', $transfer))
        ->assertSessionHasErrors('items');

    expect(app(StockService::class)->qtyFor($from->id, $item->id))->toBe('2.000')
        ->and(app(StockService::class)->qtyFor($to->id, $item->id))->toBe('0.000')
        ->and($transfer->fresh()->status)->toBe(StockTransferStatus::Disetujui);
});

test('keputusan kedua pada transfer ditolak', function () {
    $from = trBranch('Rawamangun');
    $to = trBranch('Tebet');
    $item = trItem(100000);
    trSeed($from, $item, 10);

    $transfer = trSubmit(trPurchasing(), $from, $to, $item, 2);

    $this->actingAs(trPurchasing())
        ->post(route('transfers.decide', $transfer), ['decision' => 'setuju'])
        ->assertRedirect();

    $this->actingAs(trPurchasing())
        ->post(route('transfers.decide', $transfer), ['decision' => 'tolak', 'reason' => 'Batal setelah disetujui'])
        ->assertSessionHasErrors('decision');

    expect($transfer->fresh()->status)->toBe(StockTransferStatus::Disetujui);
});
