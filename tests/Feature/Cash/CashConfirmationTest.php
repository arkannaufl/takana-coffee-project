<?php

use App\Enums\CashTransactionStatus;
use App\Enums\PurchaseStatus;
use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use App\Support\CashBalance;
use Database\Seeders\CashSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->seed(CashSeeder::class);
});

function cfBranch(): Branch
{
    return Branch::factory()->create();
}

function cfItem(float $unitPrice = 100000): Item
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

function cfPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

function cfKeuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function cfAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

/**
 * Jalankan alur P5 lengkap (ajukan -> setuju -> terima) sehingga terbentuk satu draft kas.
 */
function cfDraftKas(Branch $branch, Item $item, float $qty, ?CashAccount $account = null): CashTransaction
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

    test()->actingAs(cfPurchasing())->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => $qty]],
    ])->assertRedirect();

    $account ??= CashAccount::query()->firstOrFail();

    test()->actingAs(cfPurchasing())->post(route('purchases.receive', $purchase->fresh()), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => $row->id, 'qty_received' => $qty]],
        'foto_barang' => [UploadedFile::fake()->image('barang.jpg', 800, 600)],
    ])->assertRedirect();

    return CashTransaction::query()->latest('id')->firstOrFail();
}

test('penerimaan barang menghasilkan satu draft yang muncul di daftar draft kas', function () {
    $purchase = null;
    $branch = cfBranch();
    $item = cfItem(100000);

    $draft = cfDraftKas($branch, $item, 4);
    $purchase = PurchaseRequest::query()->findOrFail($draft->source_id);

    expect($draft->status)->toBe(CashTransactionStatus::Draft)
        ->and((float) $draft->amount)->toBe(400000.0)
        ->and($purchase->status)->toBe(PurchaseStatus::Diterima);

    $this->actingAs(cfKeuangan())
        ->get(route('cash.drafts.index'))
        ->assertOk()
        ->assertSee($purchase->code);
});

test('manager keuangan mengonfirmasi draft menjadi final', function () {
    $branch = cfBranch();
    $item = cfItem(100000);
    $draft = cfDraftKas($branch, $item, 4);
    $manager = cfKeuangan();

    $this->actingAs($manager)
        ->post(route('cash.drafts.confirm', $draft))
        ->assertRedirect(route('cash.drafts.index'));

    $fresh = $draft->fresh();

    expect($fresh->status)->toBe(CashTransactionStatus::Final)
        ->and($fresh->confirmed_by)->toBe($manager->id)
        ->and($fresh->confirmed_at)->not->toBeNull();
});

test('konfirmasi kedua ditolak tanpa mengubah waktu konfirmasi', function () {
    $branch = cfBranch();
    $item = cfItem(100000);
    $draft = cfDraftKas($branch, $item, 4);
    $manager = cfKeuangan();

    $this->actingAs($manager)->post(route('cash.drafts.confirm', $draft))->assertRedirect();
    $confirmedAt = $draft->fresh()->confirmed_at;

    $this->actingAs($manager)
        ->from(route('cash.drafts.index'))
        ->post(route('cash.drafts.confirm', $draft))
        ->assertRedirect(route('cash.drafts.index'))
        ->assertSessionHasErrors('transaction');

    $fresh = $draft->fresh();

    expect($fresh->status)->toBe(CashTransactionStatus::Final)
        ->and($fresh->confirmed_at->equalTo($confirmedAt))->toBeTrue();
});

test('admin tidak boleh mengonfirmasi draft kas', function () {
    $branch = cfBranch();
    $item = cfItem(100000);
    $draft = cfDraftKas($branch, $item, 4);

    $this->actingAs(cfAdmin())
        ->post(route('cash.drafts.confirm', $draft))
        ->assertForbidden();

    expect($draft->fresh()->status)->toBe(CashTransactionStatus::Draft);
});

test('manager purchasing tidak boleh membuka halaman draft kas', function () {
    $this->actingAs(cfPurchasing())
        ->get(route('cash.drafts.index'))
        ->assertForbidden();
});

test('menghapus draft tidak mengubah saldo akun', function () {
    $account = CashAccount::query()->where('name', 'BCA')->firstOrFail();
    $branch = cfBranch();
    $item = cfItem(100000);
    $draft = cfDraftKas($branch, $item, 4, $account);
    $manager = cfKeuangan();

    $balanceBefore = CashBalance::balanceFor($account->id);

    $this->actingAs($manager)
        ->delete(route('cash.drafts.destroy', $draft))
        ->assertRedirect(route('cash.drafts.index'));

    expect(CashTransaction::query()->whereKey($draft->id)->exists())->toBeFalse()
        ->and(CashBalance::balanceFor($account->id))->toBe($balanceBefore);
});

test('konfirmasi draft menurunkan saldo akun sebesar nominal draft', function () {
    $account = CashAccount::query()->where('name', 'BCA')->firstOrFail();
    $account->update(['opening_balance' => 5000000]);
    $branch = cfBranch();
    $item = cfItem(100000);
    $draft = cfDraftKas($branch, $item, 4, $account);
    $manager = cfKeuangan();

    expect(CashBalance::balanceFor($account->id))->toBe('5000000.00');

    $this->actingAs($manager)->post(route('cash.drafts.confirm', $draft))->assertRedirect();

    expect(CashBalance::balanceFor($account->id))->toBe('4600000.00');
});

test('konfirmasi draft tidak menulis pergerakan stok baru', function () {
    $branch = cfBranch();
    $item = cfItem(100000);
    $draft = cfDraftKas($branch, $item, 4);
    $manager = cfKeuangan();

    $movementsBefore = StockMovement::query()->count();
    $qtyBefore = app(StockService::class)->qtyFor($branch->id, $item->id);

    $this->actingAs($manager)->post(route('cash.drafts.confirm', $draft))->assertRedirect();

    expect(StockMovement::query()->count())->toBe($movementsBefore)
        ->and(app(StockService::class)->qtyFor($branch->id, $item->id))->toBe($qtyBefore);
});

test('draft yang sudah final tidak bisa dihapus lewat jalur draft', function () {
    $branch = cfBranch();
    $item = cfItem(100000);
    $draft = cfDraftKas($branch, $item, 4);
    $manager = cfKeuangan();

    $this->actingAs($manager)->post(route('cash.drafts.confirm', $draft))->assertRedirect();

    $this->actingAs($manager)
        ->delete(route('cash.drafts.destroy', $draft))
        ->assertRedirect(route('cash.drafts.index'))
        ->assertSessionHasErrors('transaction');

    expect(CashTransaction::query()->whereKey($draft->id)->exists())->toBeTrue();
});
