<?php

use App\Models\Branch;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function stockUiFixtures(): array
{
    $branch = Branch::factory()->create(['name' => 'Cabang Stok', 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'branch_id' => $branch->id]);
    $purchasing = User::factory()->create([
        'role' => 'manager',
        'division' => 'purchasing',
        'branch_id' => $branch->id,
    ]);

    $aman = Item::factory()->create(['name' => 'Biji Arabika', 'unit' => 'kg', 'min_stock' => 5]);
    $menipis = Item::factory()->create(['name' => 'Susu Segar', 'unit' => 'liter', 'min_stock' => 10]);

    StockMovement::create([
        'branch_id' => $branch->id,
        'item_id' => $aman->id,
        'type' => 'penerimaan',
        'qty' => 20,
        'user_id' => $admin->id,
    ]);

    StockMovement::create([
        'branch_id' => $branch->id,
        'item_id' => $menipis->id,
        'type' => 'penerimaan',
        'qty' => 4,
        'user_id' => $admin->id,
    ]);

    return compact('branch', 'admin', 'purchasing', 'aman', 'menipis');
}

it('menampilkan kartu ringkasan dan tab stok pada halaman stok', function () {
    $data = stockUiFixtures();

    $html = $this->actingAs($data['admin'])->get(route('stock.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="stock-summary"')
        ->toMatch('/data-card="stock-summary"[\s\S]*?data-summary="total">\s*2\s*</')
        ->toMatch('/data-card="stock-summary"[\s\S]*?data-summary="aman">\s*1\s*</')
        ->toMatch('/data-card="stock-summary"[\s\S]*?data-summary="menipis">\s*1\s*</')
        ->toContain('data-tab="low"')
        ->toContain('data-status="menipis"')
        ->toContain('data-status="aman"')
        ->toContain('tabular-nums');
});

it('menyaring tabel stok hanya yang menipis lewat tab', function () {
    $data = stockUiFixtures();

    $html = $this->actingAs($data['admin'])->get(route('stock.index', ['low' => 1]))->assertOk()->getContent();

    expect($html)
        ->toContain('data-status="menipis"')
        ->not->toContain('data-status="aman"');
});

it('menyediakan modal penyesuaian stok dengan alasan wajib', function () {
    $data = stockUiFixtures();

    $html = $this->actingAs($data['purchasing'])->get(route('stock.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-modal="stock-adjustment"')
        ->toContain('name="direction"')
        ->toContain('name="qty"')
        ->toContain('name="note"')
        ->toContain('minlength="10"');
});

it('menampilkan filter dan tabel pergerakan stok', function () {
    $data = stockUiFixtures();

    $html = $this->actingAs($data['admin'])->get(route('stock.movements'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-filter="stock-movements"')
        ->toContain('name="type"')
        ->toContain('name="item_id"')
        ->toContain('name="from"')
        ->toContain('name="to"')
        ->toContain('Biji Arabika');

    $filtered = $this->actingAs($data['admin'])
        ->get(route('stock.movements', ['item_id' => $data['menipis']->id]))
        ->assertOk()
        ->getContent();

    expect($filtered)
        ->toContain('data-movement-item="'.$data['menipis']->id.'"')
        ->not->toContain('data-movement-item="'.$data['aman']->id.'"');
});
