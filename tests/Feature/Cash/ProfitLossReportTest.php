<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Support\ProfitLossQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

function plAccount(): CashAccount
{
    return CashAccount::query()->create([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 0,
        'opening_date' => '2026-01-01',
        'is_active' => true,
    ]);
}

function plCategory(string $code, string $name = 'Kategori'): ExpenseCategory
{
    return ExpenseCategory::query()->create([
        'code' => $code,
        'name' => $name,
        'is_system' => false,
        'is_active' => true,
    ]);
}

function plTransaction(CashAccount $account, string $type, float $amount, string $date, ?int $categoryId = null, string $status = 'final'): CashTransaction
{
    $user = User::firstWhere('role', 'manager') ?? User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

    return CashTransaction::query()->create([
        'date' => $date,
        'type' => $type,
        'cash_account_id' => $account->id,
        'expense_category_id' => $categoryId,
        'amount' => $amount,
        'status' => $status,
        'created_by' => $user->id,
    ]);
}

function plAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function plKeuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function plRequest(array $query = []): Request
{
    return Request::create('/cash/profit-loss', 'GET', $query);
}

test('laba rugi memisahkan kas masuk dan keluar final', function () {
    $account = plAccount();
    $gaji = plCategory('1.1', 'Gaji');
    $beli = plCategory('1.2', 'Beli Barang');

    plTransaction($account, 'masuk', 2000000, '2026-12-10');
    plTransaction($account, 'keluar', 1200000, '2026-12-11', $gaji->id);
    plTransaction($account, 'keluar', 300000, '2026-12-12', $beli->id);
    plTransaction($account, 'keluar', 500000, '2026-12-13', $gaji->id, 'draft');

    $result = ProfitLossQuery::build(plRequest(['from' => '2026-12-01', 'to' => '2026-12-31']));

    expect($result['income'])->toBe('2000000.00')
        ->and($result['expense'])->toBe('1500000.00')
        ->and($result['net'])->toBe('500000.00')
        ->and($result['period'])->toBe('harian');
});

test('rincian per kategori mengabaikan draft dan urut menurun', function () {
    $account = plAccount();
    $gaji = plCategory('1.1', 'Gaji');
    $beli = plCategory('1.2', 'Beli Barang');
    plCategory('1.3', 'Tanpa Transaksi');

    plTransaction($account, 'masuk', 2000000, '2026-12-10');
    plTransaction($account, 'keluar', 1200000, '2026-12-11', $gaji->id);
    plTransaction($account, 'keluar', 300000, '2026-12-12', $beli->id);
    plTransaction($account, 'keluar', 900000, '2026-12-13', $beli->id, 'draft');

    $result = ProfitLossQuery::build(plRequest(['from' => '2026-12-01', 'to' => '2026-12-31']));
    $categories = $result['by_category'];

    expect($categories)->toHaveCount(2)
        ->and($categories[0]['code'])->toBe('1.1')
        ->and($categories[0]['total'])->toBe('1200000.00')
        ->and($categories[1]['code'])->toBe('1.2')
        ->and($categories[1]['total'])->toBe('300000.00');
});

test('periode harian menghasilkan satu baris per tanggal', function () {
    $account = plAccount();
    $gaji = plCategory('1.1', 'Gaji');

    plTransaction($account, 'masuk', 1000000, '2026-12-10');
    plTransaction($account, 'masuk', 400000, '2026-12-10');
    plTransaction($account, 'keluar', 250000, '2026-12-11', $gaji->id);

    $result = ProfitLossQuery::build(plRequest(['from' => '2026-12-01', 'to' => '2026-12-31', 'period' => 'harian']));
    $rows = $result['rows'];

    expect($rows)->toHaveCount(2)
        ->and($rows[0]['label'])->toBe('2026-12-10')
        ->and($rows[0]['masuk'])->toBe('1400000.00')
        ->and($rows[0]['keluar'])->toBe('0.00')
        ->and($rows[0]['net'])->toBe('1400000.00')
        ->and($rows[1]['label'])->toBe('2026-12-11')
        ->and($rows[1]['net'])->toBe('-250000.00');
});

test('periode bulanan mengelompokkan per bulan', function () {
    $account = plAccount();
    $gaji = plCategory('1.1', 'Gaji');

    plTransaction($account, 'masuk', 1000000, '2026-11-10');
    plTransaction($account, 'keluar', 400000, '2026-11-20', $gaji->id);
    plTransaction($account, 'masuk', 900000, '2026-12-05');

    $result = ProfitLossQuery::build(plRequest(['from' => '2026-11-01', 'to' => '2026-12-31', 'period' => 'bulanan']));
    $rows = $result['rows'];

    expect($result['period'])->toBe('bulanan')
        ->and($rows)->toHaveCount(2)
        ->and($rows[0]['label'])->toBe('2026-11')
        ->and($rows[0]['masuk'])->toBe('1000000.00')
        ->and($rows[0]['keluar'])->toBe('400000.00')
        ->and($rows[0]['net'])->toBe('600000.00')
        ->and($rows[1]['label'])->toBe('2026-12')
        ->and($rows[1]['net'])->toBe('900000.00');
});

test('periode tidak dikenal jatuh ke harian', function () {
    plAccount();

    $result = ProfitLossQuery::build(plRequest(['period' => 'mingguan']));

    expect($result['period'])->toBe('harian');
});

test('manager keuangan tidak boleh membuka laba rugi', function () {
    plAccount();

    $this->actingAs(plKeuangan())
        ->get(route('cash.profit-loss'))
        ->assertForbidden();
});

test('admin membuka laba rugi dan halaman memuat wadah grafik', function () {
    $account = plAccount();
    $gaji = plCategory('1.1', 'Gaji');

    plTransaction($account, 'masuk', 2000000, now()->toDateString());
    plTransaction($account, 'keluar', 1200000, now()->toDateString(), $gaji->id);

    $this->actingAs(plAdmin())
        ->get(route('cash.profit-loss'))
        ->assertOk()
        ->assertSee('data-cash-chart', false)
        ->assertSee('2.000.000')
        ->assertSee('1.200.000')
        ->assertSee('800.000');
});

test('export laba rugi memakai angka yang sama dengan tabel', function () {
    $account = plAccount();
    $gaji = plCategory('1.1', 'Gaji');

    plTransaction($account, 'masuk', 2000000, '2026-12-10');
    plTransaction($account, 'keluar', 1200000, '2026-12-11', $gaji->id);

    $response = $this->actingAs(plAdmin())->get(route('exports.download', [
        'subject' => 'profit_loss',
        'from' => '2026-12-01',
        'to' => '2026-12-31',
        'period' => 'harian',
    ]));

    $response->assertOk();

    $rows = readXlsxRows($response);

    expect($rows[0])->toHaveCount(4)
        ->and($rows[0][0])->toBe('Periode')
        ->and($rows[0][1])->toBe('Kas Masuk')
        ->and($rows[0][2])->toBe('Kas Keluar')
        ->and($rows[0][3])->toBe('Laba Bersih')
        ->and($rows)->toHaveCount(3)
        ->and($rows[1][0])->toBe('2026-12-10')
        ->and((float) $rows[1][1])->toBe(2000000.0)
        ->and((float) $rows[2][2])->toBe(1200000.0)
        ->and((float) $rows[2][3])->toBe(-1200000.0);
});

test('manager keuangan tidak boleh export laba rugi', function () {
    plAccount();

    $this->actingAs(plKeuangan())
        ->get(route('exports.download', ['subject' => 'profit_loss']))
        ->assertForbidden();
});
