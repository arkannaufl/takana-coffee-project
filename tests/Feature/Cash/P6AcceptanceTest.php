<?php

use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\CashBalance;
use App\Support\CashFlowQuery;
use App\Support\ProfitLossQuery;
use Database\Seeders\CashSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->seed(CashSeeder::class);
});

function accAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function accKeuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function accPurchasing(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
}

function accReportRequest(array $query): Request
{
    return Request::create('/cash/report', 'GET', $query);
}

test('rantai penerimaan barang sampai laporan kas konsisten', function () {
    $admin = accAdmin();
    $keuangan = accKeuangan();
    $purchasing = accPurchasing();

    // 1. Manager keuangan mengisi saldo awal akun kas.
    $account = CashAccount::query()->where('name', 'BCA')->firstOrFail();
    $this->actingAs($admin)->put(route('cash.accounts.update', $account), [
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 10000000,
        'opening_date' => now()->subMonth()->toDateString(),
        'is_active' => true,
    ])->assertRedirect();

    // 2. Pemasukan manual.
    $this->actingAs($keuangan)->post(route('cash.transactions.store'), [
        'date' => now()->toDateString(),
        'type' => 'masuk',
        'cash_account_id' => $account->id,
        'amount' => 3000000,
        'note' => 'Setoran penjualan harian',
    ])->assertRedirect();

    expect(CashBalance::balanceFor($account->id))->toBe('13000000.00');

    // 3. Staf mengajukan pembelian, purchasing memutuskan.
    $branch = Branch::factory()->create();
    $item = Item::factory()->create([
        'name' => 'Susu UHT',
        'unit' => 'liter',
        'package_qty' => 1,
        'package_price' => 50000,
        'min_stock' => 1,
        'is_active' => true,
    ]);
    $staff = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pengajuan_pembelian'],
        'is_active' => true,
    ]);

    $this->actingAs($staff)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(2)->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => 10]],
    ])->assertRedirect();

    $purchase = PurchaseRequest::query()->latest('id')->firstOrFail();
    $row = $purchase->items()->sole();

    $this->actingAs($purchasing)->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $row->id, 'qty_approved' => 10]],
    ])->assertRedirect();

    // 4. Penerimaan barang berbukti -> draft kas lahir.
    $this->actingAs($purchasing)->post(route('purchases.receive', $purchase->fresh()), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => $row->id, 'qty_received' => 10]],
        'foto_barang' => [UploadedFile::fake()->image('barang.jpg', 800, 600)],
    ])->assertRedirect();

    $draft = CashTransaction::query()->where('source_type', $purchase->getMorphClass())
        ->where('source_id', $purchase->id)
        ->sole();

    expect((float) $draft->amount)->toBe(500000.0)
        ->and($draft->status->value)->toBe('draft');

    // 5. Draft belum memengaruhi saldo maupun laporan.
    $from = now()->startOfMonth()->toDateString();
    $to = now()->toDateString();
    $range = ['from' => $from, 'to' => $to];

    expect(CashBalance::balanceFor($account->id))->toBe('13000000.00');

    $flowBefore = CashFlowQuery::totals(CashFlowQuery::build(accReportRequest($range)));
    $plBefore = ProfitLossQuery::build(accReportRequest($range));

    expect($flowBefore['keluar'])->toBe('0.00')
        ->and($plBefore['expense'])->toBe('0.00')
        ->and($plBefore['net'])->toBe('3000000.00');

    // 6. Manager keuangan mengonfirmasi draft.
    $this->actingAs($keuangan)
        ->post(route('cash.drafts.confirm', $draft))
        ->assertRedirect(route('cash.drafts.index'));

    expect(CashBalance::balanceFor($account->id))->toBe('12500000.00');

    $flowAfter = CashFlowQuery::totals(CashFlowQuery::build(accReportRequest($range)));
    $plAfter = ProfitLossQuery::build(accReportRequest($range));

    expect($flowAfter['keluar'])->toBe('500000.00')
        ->and($flowAfter['saldo_akhir'])->toBe('12500000.00')
        ->and($plAfter['expense'])->toBe('500000.00')
        ->and($plAfter['net'])->toBe('2500000.00')
        ->and($plAfter['by_category'])->toHaveCount(1)
        ->and($plAfter['by_category'][0]['code'])->toBe('1.2');
});

test('halaman kas hanya terbuka untuk role berhak', function () {
    $admin = accAdmin();
    $keuangan = accKeuangan();

    $pages = [
        'cash.accounts.index',
        'cash.categories.index',
        'cash.drafts.index',
        'cash.flow',
        'manager.cash.index',
    ];

    foreach ($pages as $route) {
        $this->actingAs($admin)->get(route($route))->assertOk();
        $this->actingAs($keuangan)->get(route($route))->assertOk();
    }

    $this->actingAs($admin)->get(route('cash.profit-loss'))->assertOk();
    $this->actingAs($keuangan)->get(route('cash.profit-loss'))->assertForbidden();

    foreach ([accPurchasing(), User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true])] as $outsider) {
        foreach (array_merge($pages, ['cash.profit-loss']) as $route) {
            $this->actingAs($outsider)->get(route($route))->assertForbidden();
        }
    }
});

test('admin melihat draft kas tanpa tombol konfirmasi atau hapus', function () {
    $draft = CashTransaction::query()->create([
        'date' => now()->toDateString(),
        'type' => 'keluar',
        'cash_account_id' => CashAccount::query()->where('name', 'BCA')->firstOrFail()->id,
        'expense_category_id' => ExpenseCategory::query()->where('code', '1.2')->firstOrFail()->id,
        'amount' => 125000,
        'status' => 'draft',
        'created_by' => accPurchasing()->id,
    ]);

    $response = $this->actingAs(accAdmin())->get(route('cash.drafts.index'));

    $response->assertOk()
        ->assertSee('Hanya lihat')
        ->assertDontSee(route('cash.drafts.confirm', $draft), false)
        ->assertDontSee(route('cash.drafts.destroy', $draft), false);
});

test('hapus kategori yang ditolak tetap di halaman kategori dengan pesan error', function () {
    $category = ExpenseCategory::query()->where('code', '1.2')->firstOrFail();

    $this->actingAs(accKeuangan())
        ->from(route('cash.categories.index'))
        ->delete(route('cash.categories.destroy', $category))
        ->assertRedirect(route('cash.categories.index'))
        ->assertSessionHasErrors('category');

    $this->actingAs(accKeuangan())
        ->followingRedirects()
        ->from(route('cash.categories.index'))
        ->delete(route('cash.categories.destroy', $category))
        ->assertOk()
        ->assertSee('Kategori sistem tidak boleh dihapus.');
});

test('ringkasan dashboard mengabaikan akun kas nonaktif', function () {
    $active = CashAccount::query()->where('name', 'BCA')->firstOrFail();

    $inactive = CashAccount::query()->create([
        'name' => 'Akun Lama',
        'type' => 'cash',
        'opening_balance' => 0,
        'opening_date' => now()->subMonth()->toDateString(),
        'is_active' => false,
    ]);

    $admin = accAdmin();

    foreach ([[$active->id, 400000], [$inactive->id, 900000]] as [$accountId, $amount]) {
        CashTransaction::query()->create([
            'date' => now()->toDateString(),
            'type' => 'masuk',
            'cash_account_id' => $accountId,
            'amount' => $amount,
            'status' => 'final',
            'created_by' => $admin->id,
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('400.000')
        ->assertDontSee('1.300.000');
});

test('transaksi kas non final tidak bisa diubah atau dihapus lewat rute transaksi', function () {
    $draft = CashTransaction::query()->create([
        'date' => now()->toDateString(),
        'type' => 'keluar',
        'cash_account_id' => CashAccount::query()->where('name', 'BCA')->firstOrFail()->id,
        'expense_category_id' => ExpenseCategory::query()->where('code', '1.2')->firstOrFail()->id,
        'amount' => 100000,
        'status' => 'draft',
        'created_by' => accKeuangan()->id,
    ]);

    $keuangan = accKeuangan();

    $this->actingAs($keuangan)
        ->put(route('cash.transactions.update', $draft), [
            'date' => now()->toDateString(),
            'type' => 'keluar',
            'cash_account_id' => $draft->cash_account_id,
            'expense_category_id' => $draft->expense_category_id,
            'amount' => 200000,
        ])
        ->assertForbidden();

    $this->actingAs($keuangan)
        ->delete(route('cash.transactions.destroy', $draft))
        ->assertForbidden();

    expect((float) $draft->fresh()->amount)->toBe(100000.0);
});

test('export kas mengikuti role yang berhak', function () {
    $admin = accAdmin();
    $keuangan = accKeuangan();

    $subjects = ['cash_accounts', 'expense_categories', 'cash_transactions', 'cash_flow', 'profit_loss'];

    foreach ($subjects as $subject) {
        $this->actingAs($admin)->get(route('exports.download', ['subject' => $subject]))->assertOk();
    }

    foreach (['cash_accounts', 'expense_categories', 'cash_transactions', 'cash_flow'] as $subject) {
        $this->actingAs($keuangan)->get(route('exports.download', ['subject' => $subject]))->assertOk();
    }

    $this->actingAs($keuangan)
        ->get(route('exports.download', ['subject' => 'profit_loss']))
        ->assertForbidden();

    $outsider = accPurchasing();

    foreach ($subjects as $subject) {
        $this->actingAs($outsider)
            ->get(route('exports.download', ['subject' => $subject]))
            ->assertForbidden();
    }
});
