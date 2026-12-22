<?php

use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Item;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\CashSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function srAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function srPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

function srKeuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function srBranch(string $name): Branch
{
    return Branch::factory()->create(['name' => $name]);
}

function srItem(string $name = 'Susu UHT', float $unitPrice = 100000): Item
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

function srStock(Branch $branch, Item $item, float $qty): void
{
    app(StockService::class)->record(
        $branch->id,
        $item->id,
        StockMovementType::Penerimaan,
        $qty,
        (float) $item->unit_price,
        $item,
        srAdmin(),
        'Seed uji',
    );
}

dataset('subject_export', [
    'stocks' => ['stocks', 'Cabang'],
    'stock_movements' => ['stock_movements', 'Waktu'],
    'stock_usages' => ['stock_usages', 'Kode'],
    'purchase_requests' => ['purchase_requests', 'Kode'],
    'stock_transfers' => ['stock_transfers', 'Kode'],
    'cash_transactions' => ['cash_transactions', 'Tanggal'],
]);

test('setiap subject export dapat diunduh role berwenang dengan header benar', function (string $subject, string $firstHeader) {
    $this->seed(CashSeeder::class);

    $actor = $subject === 'cash_transactions' ? srAdmin() : srPurchasing();

    $response = $this->actingAs($actor)->get(route('exports.download', ['subject' => $subject]));

    $response->assertOk();

    $rows = readXlsxRows($response);

    expect($rows)->not->toBeEmpty()
        ->and($rows[0][0])->toBe($firstHeader);
})->with('subject_export');

test('staf tidak boleh mengunduh subject stok mana pun', function (string $subject) {
    $this->seed(CashSeeder::class);

    $staff = User::factory()->create([
        'role' => 'staf',
        'staff_menus' => ['pemakaian_stok', 'pengajuan_pembelian'],
        'is_active' => true,
    ]);

    $this->actingAs($staff)
        ->get(route('exports.download', ['subject' => $subject]))
        ->assertForbidden();
})->with('subject_export');

test('manager purchasing tidak boleh mengunduh kas', function () {
    $this->seed(CashSeeder::class);

    $this->actingAs(srPurchasing())
        ->get(route('exports.download', ['subject' => 'cash_transactions']))
        ->assertForbidden();
});

test('manager keuangan boleh mengunduh kas tetapi tidak stok', function () {
    $this->seed(CashSeeder::class);

    $this->actingAs(srKeuangan())
        ->get(route('exports.download', ['subject' => 'cash_transactions']))
        ->assertOk();

    $this->actingAs(srKeuangan())
        ->get(route('exports.download', ['subject' => 'stocks']))
        ->assertForbidden();
});

test('filter branch_id mempersempit baris export stok', function () {
    $paus = srBranch('Rawamangun Paus');
    $tebet = srBranch('Tebet');
    $item = srItem();

    srStock($paus, $item, 10);
    srStock($tebet, $item, 5);

    $all = readXlsxRows(
        $this->actingAs(srAdmin())->get(route('exports.download', ['subject' => 'stocks']))
    );

    $filtered = readXlsxRows(
        $this->actingAs(srAdmin())->get(route('exports.download', ['subject' => 'stocks', 'branch_id' => $tebet->id]))
    );

    expect($all)->toHaveCount(3)
        ->and($filtered)->toHaveCount(2)
        ->and($filtered[1][0])->toBe('Tebet')
        ->and((float) $filtered[1][2])->toBe(5.0);
});

test('filter branch_id mempersempit pergerakan stok', function () {
    $paus = srBranch('Rawamangun Paus');
    $tebet = srBranch('Tebet');
    $item = srItem();

    srStock($paus, $item, 10);
    srStock($tebet, $item, 5);

    $rows = readXlsxRows(
        $this->actingAs(srAdmin())->get(route('exports.download', ['subject' => 'stock_movements', 'branch_id' => $paus->id]))
    );

    expect($rows)->toHaveCount(2)->and($rows[1][2])->toBe('Rawamangun Paus');
});

test('export pemakaian stok memuat kode dan subtotal', function () {
    $branch = srBranch('Rawamangun Paus');
    $item = srItem('Susu UHT', 100000);
    srStock($branch, $item, 10);

    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pemakaian_stok'],
        'is_active' => true,
    ]);

    $this->actingAs($staff)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'note' => 'Pemakaian pagi',
        'items' => [['item_id' => $item->id, 'qty' => 2]],
    ])->assertRedirect();

    $rows = readXlsxRows(
        $this->actingAs(srPurchasing())->get(route('exports.download', ['subject' => 'stock_usages']))
    );

    expect($rows)->toHaveCount(2)
        ->and($rows[1][0])->toStartWith('SU-')
        ->and((float) $rows[1][6])->toBe(200000.0);
});

test('filter status mempersempit export transfer', function () {
    $from = srBranch('Rawamangun Paus');
    $to = srBranch('Tebet');
    $item = srItem();
    srStock($from, $item, 10);

    $this->actingAs(srPurchasing())->post(route('transfers.store'), [
        'from_branch_id' => $from->id,
        'to_branch_id' => $to->id,
        'items' => [['item_id' => $item->id, 'qty' => 2]],
    ])->assertRedirect();

    $transfer = StockTransfer::query()->sole();

    $this->actingAs(srPurchasing())
        ->post(route('transfers.decide', $transfer), ['decision' => 'setuju'])
        ->assertRedirect();

    $menunggu = readXlsxRows(
        $this->actingAs(srPurchasing())->get(route('exports.download', ['subject' => 'stock_transfers', 'status' => 'menunggu']))
    );

    $disetujui = readXlsxRows(
        $this->actingAs(srPurchasing())->get(route('exports.download', ['subject' => 'stock_transfers', 'status' => 'disetujui']))
    );

    expect($menunggu)->toHaveCount(1)
        ->and($disetujui)->toHaveCount(2)
        ->and($disetujui[1][3])->toBe('Disetujui');
});

test('halaman index stok dan pengadaan menampilkan tombol export bagi purchasing', function (string $routeName) {
    $this->actingAs(srPurchasing())->get(route($routeName))->assertOk()->assertSee('Export XLSX');
})->with(['stock.index', 'purchases.index', 'transfers.index']);

test('menu operasional memuat pengajuan pembelian dan transfer stok untuk purchasing', function () {
    $response = $this->actingAs(srPurchasing())->get(route('manager.dashboard'));

    $response->assertOk();
    $response->assertSee('Pengajuan Pembelian');
    $response->assertSee('Transfer Stok');
});

test('menu operasional menyembunyikan pengajuan pembelian dari manager non-purchasing', function () {
    $operasional = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);

    $response = $this->actingAs($operasional)->get(route('manager.dashboard'));

    $response->assertOk();
    $response->assertDontSee('Transfer Stok');
});

test('export tidak membocorkan path penyimpanan privat', function (string $subject) {
    $this->seed(CashSeeder::class);

    $branch = srBranch('Rawamangun Paus');
    $item = srItem();
    srStock($branch, $item, 5);

    $rows = readXlsxRows(
        $this->actingAs(srAdmin())->get(route('exports.download', ['subject' => $subject]))
    );

    foreach ($rows as $row) {
        foreach ($row as $cell) {
            $text = (string) $cell;
            expect($text)->not->toContain('storage/app')
                ->and($text)->not->toContain('attachments/');
        }
    }
})->with('subject_export');
