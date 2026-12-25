<?php

use App\Enums\StaffMenu;
use App\Models\Branch;
use App\Models\Item;
use App\Models\StockUsage;
use App\Models\StockUsageItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function stockUsageUiFixtures(): array
{
    $branch = Branch::factory()->create(['name' => 'Cabang Pemakaian', 'is_active' => true]);
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => [StaffMenu::PemakaianStok->value],
    ]);

    $item = Item::factory()->create(['name' => 'Susu Segar', 'unit' => 'liter', 'min_stock' => 5]);

    $usage = StockUsage::create([
        'code' => 'SU-UJI-001',
        'branch_id' => $branch->id,
        'usage_date' => today(),
        'submitted_by' => $staff->id,
        'note' => 'Pemakaian shift pagi',
    ]);

    StockUsageItem::create([
        'stock_usage_id' => $usage->id,
        'item_id' => $item->id,
        'qty' => 2,
        'unit_cost' => 18000,
        'subtotal' => 36000,
    ]);

    return compact('branch', 'staff', 'item', 'usage');
}

it('menampilkan daftar pemakaian stok dengan kartu ringkasan dan tabel', function () {
    $data = stockUsageUiFixtures();

    $html = $this->actingAs($data['staff'])->get(route('staff.stock-usage.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="usage-summary"')
        ->toContain('data-filter="stock-usages"')
        ->toContain('SU-UJI-001')
        ->toContain('data-usage-row="'.$data['usage']->id.'"');
});

it('menampilkan modal pemakaian dengan baris barang dinamis', function () {
    $data = stockUsageUiFixtures();

    $html = $this->actingAs($data['staff'])->get(route('staff.stock-usage.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('Catat Pemakaian Stok')  // judul modal
        ->toContain('name="usage_date"')
        ->toContain('name="note"')
        ->toContain('x-data')
        ->toContain('Tambah barang')
        ->toContain('Susu Segar');
});

it('menampilkan detail pemakaian beserta total nilai', function () {
    $data = stockUsageUiFixtures();

    $html = $this->actingAs($data['staff'])->get(route('staff.stock-usage.show', $data['usage']))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="usage-summary"')
        ->toContain('SU-UJI-001')
        ->toContain('Susu Segar')
        ->toContain('36.000');
});
