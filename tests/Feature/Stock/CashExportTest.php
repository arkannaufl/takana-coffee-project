<?php

use App\Enums\CashTransactionStatus;
use App\Enums\PurchaseStatus;
use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\User;
use Database\Seeders\CashSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->seed(CashSeeder::class);
});

function prxBranch(): Branch
{
    return Branch::factory()->create();
}

function prxItem(float $unitPrice = 50000): Item
{
    return Item::factory()->create([
        'name' => 'Gula Aren',
        'unit' => 'kg',
        'package_qty' => 1,
        'package_price' => $unitPrice,
        'min_stock' => 1,
        'is_active' => true,
    ]);
}

function prxPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

function prxAccepted(Branch $branch, Item $item, float $qty): PurchaseRequest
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

    $total = (float) $purchase->total_requested;
    $approver = $total >= 1000000
        ? User::factory()->create(['role' => 'admin', 'is_active' => true])
        : prxPurchasing();

    test()->actingAs($approver)->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => $qty]],
    ])->assertRedirect();

    return $purchase->fresh();
}

test('export draft kas hanya menyertakan draft penerimaan', function () {
    $branch = prxBranch();
    $item = prxItem(50000);
    $purchase = prxAccepted($branch, $item, 2);
    $account = CashAccount::query()->firstOrFail();

    $this->actingAs(prxPurchasing())->post(route('purchases.receive', $purchase), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => (int) $purchase->items()->sole()->id, 'qty_received' => 2]],
        'foto_barang' => [UploadedFile::fake()->image('barang.jpg', 600, 400)],
    ])->assertRedirect();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $response = $this->actingAs($admin)->get(route('exports.download', ['subject' => 'cash_transactions']));
    $response->assertOk();

    $rows = readXlsxRows($response);
    $header = $rows[0];
    $body = array_slice($rows, 1);

    expect($header)->toContain('Tanggal')
        ->and($header)->toContain('Jumlah')
        ->and($body)->toHaveCount(1)
        ->and($body[0][4])->toBe('Draft')
        ->and((float) $body[0][5])->toBe(100000.0);

    expect(CashTransaction::query()->where('status', CashTransactionStatus::Draft)->count())->toBe(1);
    expect($purchase->fresh()->status)->toBe(PurchaseStatus::Diterima);
});

test('manager purchasing tidak boleh export kas', function () {
    $this->actingAs(prxPurchasing())
        ->get(route('exports.download', ['subject' => 'cash_transactions']))
        ->assertForbidden();
});
