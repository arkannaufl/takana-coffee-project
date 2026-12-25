<?php

use App\Models\Branch;
use App\Models\Item;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function transferUiFixtures(): array
{
    $from = Branch::factory()->create(['name' => 'Cabang Asal', 'is_active' => true]);
    $to = Branch::factory()->create(['name' => 'Cabang Tujuan', 'is_active' => true]);
    $purchasing = User::factory()->create([
        'role' => 'manager',
        'division' => 'purchasing',
        'branch_id' => $from->id,
    ]);

    $item = Item::factory()->create(['name' => 'Cup 12oz', 'unit' => 'pcs']);

    $transfer = StockTransfer::create([
        'code' => 'TR-UJI-001',
        'from_branch_id' => $from->id,
        'to_branch_id' => $to->id,
        'requested_by' => $purchasing->id,
        'status' => 'menunggu',
        'total_value' => 150000,
        'note' => 'Kirim pagi',
    ]);

    StockTransferItem::create([
        'stock_transfer_id' => $transfer->id,
        'item_id' => $item->id,
        'qty' => 100,
        'unit_cost' => 1500,
        'subtotal' => 150000,
    ]);

    return compact('from', 'to', 'purchasing', 'item', 'transfer');
}

it('menampilkan kartu metrik dan tab status transfer', function () {
    $data = transferUiFixtures();

    $html = $this->actingAs($data['purchasing'])->get(route('transfers.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="transfer-metrics"')
        ->toContain('data-metric="pending"')
        ->toContain('data-metric="approved"')
        ->toContain('data-metric="rejected"')
        ->toContain('data-tab="menunggu"')
        ->toContain('TR-UJI-001');
});

it('menampilkan detail transfer dengan rute asal-tujuan dan panel keputusan', function () {
    $data = transferUiFixtures();

    $html = $this->actingAs($data['purchasing'])
        ->get(route('transfers.show', $data['transfer']))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('data-card="transfer-summary"')
        ->toContain('data-table="transfer-items"')
        ->toContain('Cabang Asal')
        ->toContain('Cabang Tujuan')
        ->toContain('data-decision-panel')
        ->toContain('name="decision"');
});

it('menampilkan modal transfer dengan asal, tujuan, dan baris barang', function () {
    $data = transferUiFixtures();

    $html = $this->actingAs($data['purchasing'])->get(route('transfers.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('name="from_branch_id"')
        ->toContain('name="to_branch_id"')
        ->toContain('Tambah barang')
        ->toContain('Cup 12oz');
});
