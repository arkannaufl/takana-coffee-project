<?php

use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\PurchaseStatus;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\CashSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->seed(CashSeeder::class);
});

function prRecBranch(): Branch
{
    return Branch::factory()->create();
}

function prRecItem(float $unitPrice = 100000): Item
{
    return Item::factory()->create([
        'name' => 'Biji Kopi Arabika',
        'unit' => 'kg',
        'package_qty' => 1,
        'package_price' => $unitPrice,
        'min_stock' => 1,
        'is_active' => true,
    ]);
}

function prRecPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

/**
 * Buat pengajuan yang sudah disetujui penuh oleh manager purchasing.
 */
function prRecApproved(Branch $branch, Item $item, float $qty): PurchaseRequest
{
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pengajuan_pembelian'],
        'is_active' => true,
    ]);

    test()->actingAs($staff)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(2)->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => $qty]],
    ])->assertRedirect();

    $purchase = PurchaseRequest::query()->latest('id')->firstOrFail();
    $row = $purchase->items()->sole();

    test()->actingAs(prRecPurchasing())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => $qty]],
    ])->assertRedirect();

    return $purchase->fresh();
}

function prApprovedId(PurchaseRequest $purchase): int
{
    return (int) $purchase->items()->sole()->id;
}

test('penerimaan tanpa bukti ditolak dan tidak menulis apa pun', function () {
    $branch = prRecBranch();
    $item = prRecItem();
    $purchase = prRecApproved($branch, $item, 4);

    $this->actingAs(prRecPurchasing())->post(route('purchases.receive', $purchase), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => 1,
        'items' => [['id' => prApprovedId($purchase), 'qty_received' => 4]],
    ])->assertSessionHasErrors('bukti');

    expect(StockMovement::query()->count())->toBe(0)
        ->and(CashTransaction::query()->count())->toBe(0)
        ->and($purchase->fresh()->status)->toBe(PurchaseStatus::Disetujui);
});

test('bukti bukan gambar ditolak', function () {
    $branch = prRecBranch();
    $item = prRecItem();
    $purchase = prRecApproved($branch, $item, 2);
    $account = CashAccount::query()->firstOrFail();

    $this->actingAs(prRecPurchasing())->post(route('purchases.receive', $purchase), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => prApprovedId($purchase), 'qty_received' => 2]],
        'foto_barang' => [UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf')],
    ])->assertSessionHasErrors('foto_barang.0');

    expect(StockMovement::query()->count())->toBe(0);
});

test('penerimaan penuh menambah stok dan membuat satu draft kas', function () {
    $branch = prRecBranch();
    $item = prRecItem(100000);
    $purchase = prRecApproved($branch, $item, 4);
    $account = CashAccount::query()->firstOrFail();

    $this->actingAs(prRecPurchasing())->post(route('purchases.receive', $purchase), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => prApprovedId($purchase), 'qty_received' => 4]],
        'foto_barang' => [UploadedFile::fake()->image('barang.jpg', 800, 600)],
    ])->assertRedirect();

    $purchase->refresh();

    expect(app(StockService::class)->qtyFor($branch->id, $item->id))->toBe('4.000')
        ->and($purchase->status)->toBe(PurchaseStatus::Diterima)
        ->and($purchase->received_at)->not->toBeNull();

    $cash = CashTransaction::query()->sole();

    expect((float) $cash->amount)->toBe(400000.0)
        ->and($cash->status)->toBe(CashTransactionStatus::Draft)
        ->and($cash->type)->toBe(CashTransactionType::Keluar)
        ->and($cash->expenseCategory?->code)->toBe('1.2')
        ->and($cash->source_type)->toBe($purchase->getMorphClass())
        ->and($cash->source_id)->toBe($purchase->id)
        ->and($purchase->attachments()->count())->toBe(1);
});

test('penerimaan sebagian mencatat selisih pada activity log', function () {
    $branch = prRecBranch();
    $item = prRecItem(100000);
    $purchase = prRecApproved($branch, $item, 5);
    $account = CashAccount::query()->firstOrFail();

    $this->actingAs(prRecPurchasing())->post(route('purchases.receive', $purchase), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => prApprovedId($purchase), 'qty_received' => 3]],
        'nota' => [UploadedFile::fake()->image('nota.jpg', 800, 600)],
    ])->assertRedirect();

    expect(app(StockService::class)->qtyFor($branch->id, $item->id))->toBe('3.000')
        ->and((float) CashTransaction::query()->sole()->amount)->toBe(300000.0)
        ->and((float) $purchase->fresh()->items()->sole()->qty_received)->toBe(3.0);

    $log = ActivityLog::query()->where('description', 'like', '%selisih%')->sole();

    expect($log->description)->toContain('2,000');
});

test('penerimaan saat status masih menunggu ditolak', function () {
    $branch = prRecBranch();
    $item = prRecItem();
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pengajuan_pembelian'],
        'is_active' => true,
    ]);

    $this->actingAs($staff)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(2)->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => 2]],
    ])->assertRedirect();

    $purchase = PurchaseRequest::query()->latest('id')->firstOrFail();
    $account = CashAccount::query()->firstOrFail();

    $this->actingAs(prRecPurchasing())->post(route('purchases.receive', $purchase), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => prApprovedId($purchase), 'qty_received' => 2]],
        'foto_barang' => [UploadedFile::fake()->image('barang.jpg')],
    ])->assertSessionHasErrors('status');

    expect(StockMovement::query()->count())->toBe(0)
        ->and($purchase->fresh()->status)->toBe(PurchaseStatus::Menunggu);
});

test('peran selain manager purchasing tidak boleh menerima barang', function () {
    $branch = prRecBranch();
    $item = prRecItem();
    $purchase = prRecApproved($branch, $item, 2);
    $account = CashAccount::query()->firstOrFail();

    $payload = [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => prApprovedId($purchase), 'qty_received' => 2]],
        'foto_barang' => [UploadedFile::fake()->image('barang.jpg')],
    ];

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $this->actingAs($admin)->post(route('purchases.receive', $purchase), $payload)->assertForbidden();

    $managerKeuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $this->actingAs($managerKeuangan)->post(route('purchases.receive', $purchase), $payload)->assertForbidden();

    expect(StockMovement::query()->count())->toBe(0);
});

test('modal penerimaan tampil di detail pengajuan', function () {
    $branch = prRecBranch();
    $item = prRecItem(100000);
    $purchase = prRecApproved($branch, $item, 2);

    $response = $this->actingAs(prRecPurchasing())->get(route('purchases.show', $purchase));

    $response->assertOk();
    $response->assertSee('data-modal="terima-modal"', false)
        ->assertSee('Terima barang');
});

test('halaman penerimaan menampilkan daftar draft kas terkait', function () {
    $branch = prRecBranch();
    $item = prRecItem(100000);
    $purchase = prRecApproved($branch, $item, 2);
    $account = CashAccount::query()->firstOrFail();

    $this->actingAs(prRecPurchasing())->post(route('purchases.receive', $purchase), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => prApprovedId($purchase), 'qty_received' => 2]],
        'foto_barang' => [UploadedFile::fake()->image('barang.jpg')],
    ])->assertRedirect();

    $draft = CashTransaction::query()->sole();

    $response = $this->actingAs(prRecPurchasing())->get(route('purchases.show', $purchase));

    $response->assertOk();
    // Draft hanya bisa diexport oleh admin / manager keuangan, jadi penerima tidak melihat tombolnya.
    $response->assertSee('Draft Kas Terkait');
    $response->assertSee($draft->account->name);
    $response->assertDontSee('Export Excel');
});

test('admin melihat ringkasan draft kas dan tombol export pada detail pengajuan', function () {
    $branch = prRecBranch();
    $item = prRecItem(100000);
    $purchase = prRecApproved($branch, $item, 2);
    $account = CashAccount::query()->firstOrFail();

    $this->actingAs(prRecPurchasing())->post(route('purchases.receive', $purchase), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => prApprovedId($purchase), 'qty_received' => 2]],
        'foto_barang' => [UploadedFile::fake()->image('barang.jpg')],
    ])->assertRedirect();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $response = $this->actingAs($admin)->get(route('purchases.show', $purchase));

    $response->assertOk();
    $response->assertSee('Draft Kas');
    $response->assertSee('Excel');
});
