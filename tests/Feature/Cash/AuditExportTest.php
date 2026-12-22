<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Support\AuditQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

function xaAccount(array $attributes = []): CashAccount
{
    return CashAccount::query()->create(array_merge([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 1000000,
        'opening_date' => '2025-01-01',
        'is_active' => true,
    ], $attributes));
}

function xaCategory(string $code, string $name): ExpenseCategory
{
    return ExpenseCategory::query()->create([
        'code' => $code,
        'name' => $name,
        'is_system' => false,
        'is_active' => true,
    ]);
}

function xaTransaction(CashAccount $account, string $type, float $amount, string $date, ?int $categoryId = null, string $status = 'final'): CashTransaction
{
    $user = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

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

function xaAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function xaKeuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

test('admin mengekspor audit bulanan dengan 12 baris dan header lima kolom', function () {
    $account = xaAccount();

    xaTransaction($account, 'masuk', 2000000, '2026-02-10');
    xaTransaction($account, 'keluar', 750000, '2026-03-11');
    xaTransaction($account, 'keluar', 1250000, '2026-04-12', null, 'draft');

    $response = $this->actingAs(xaAdmin())->get(route('exports.download', [
        'subject' => 'audit_monthly',
        'period_end' => '2026-12',
    ]));

    $response->assertOk();

    $rows = readXlsxRows($response);

    expect($rows[0])->toHaveCount(5)
        ->and($rows[0][0])->toBe('Bulan')
        ->and($rows[0][1])->toBe('Kas Masuk')
        ->and($rows[0][2])->toBe('Kas Keluar')
        ->and($rows[0][3])->toBe('Laba Bersih')
        ->and($rows[0][4])->toBe('Saldo Akhir')
        // 1 header + 12 bulan
        ->and($rows)->toHaveCount(13)
        ->and($rows[1][0])->toBe('2026-01')
        ->and($rows[12][0])->toBe('2026-12')
        // Januari kosong tetap ada
        ->and((float) $rows[1][1])->toBe(0.0)
        ->and((float) $rows[2][1])->toBe(2000000.0)
        ->and((float) $rows[3][2])->toBe(750000.0)
        // draft tidak masuk file
        ->and((float) $rows[4][2])->toBe(0.0)
        ->and((float) $rows[3][3])->toBe(-750000.0);
});

test('angka file audit bulanan sama dengan AuditQuery', function () {
    $account = xaAccount();
    xaTransaction($account, 'masuk', 400000, '2026-06-10');
    xaTransaction($account, 'keluar', 150000, '2026-07-10');

    $rows = readXlsxRows($this->actingAs(xaAdmin())->get(route('exports.download', [
        'subject' => 'audit_monthly',
        'period_end' => '2026-12',
    ])));

    $expected = AuditQuery::monthly(Request::create('/cash/audit', 'GET', ['period_end' => '2026-12']))['rows'];

    foreach ($expected as $index => $row) {
        $fileRow = $rows[$index + 1];

        expect($fileRow[0])->toBe($row['label'])
            ->and((float) $fileRow[1])->toBe((float) $row['masuk'])
            ->and((float) $fileRow[2])->toBe((float) $row['keluar'])
            ->and((float) $fileRow[3])->toBe((float) $row['net'])
            ->and((float) $fileRow[4])->toBe((float) $row['saldo_akhir']);
    }
});

test('filter periode dan akun menggeser isi file audit bulanan', function () {
    $bca = xaAccount(['name' => 'BCA']);
    $cash = xaAccount(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);

    xaTransaction($bca, 'masuk', 500000, '2025-08-10');
    xaTransaction($cash, 'masuk', 900000, '2025-08-11');
    xaTransaction($bca, 'masuk', 700000, '2026-07-10');

    $rows = readXlsxRows($this->actingAs(xaAdmin())->get(route('exports.download', [
        'subject' => 'audit_monthly',
        'period_end' => '2026-06',
        'cash_account_id' => $bca->id,
    ])));

    expect($rows[1][0])->toBe('2025-07')
        ->and($rows[12][0])->toBe('2026-06')
        ->and((float) $rows[2][1])->toBe(500000.0);

    $labels = array_map(fn ($row) => $row[0], array_slice($rows, 1));

    expect($labels)->not->toContain('2026-07');
});

test('admin mengekspor audit kategori urut menurun', function () {
    $account = xaAccount();
    $gaji = xaCategory('1.1', 'Gaji Karyawan');
    $beli = xaCategory('1.2', 'Beli Barang');
    xaCategory('1.3', 'Tanpa Transaksi');

    xaTransaction($account, 'keluar', 300000, '2026-02-10', $beli->id);
    xaTransaction($account, 'keluar', 1200000, '2026-03-10', $gaji->id);
    xaTransaction($account, 'keluar', 5000000, '2026-04-10', $gaji->id, 'draft');

    $rows = readXlsxRows($this->actingAs(xaAdmin())->get(route('exports.download', [
        'subject' => 'audit_categories',
        'period_end' => '2026-12',
    ])));

    expect($rows[0])->toHaveCount(3)
        ->and($rows[0][0])->toBe('Kode')
        ->and($rows[0][1])->toBe('Kategori')
        ->and($rows[0][2])->toBe('Total Pengeluaran')
        ->and($rows)->toHaveCount(3)
        ->and($rows[1][0])->toBe('1.1')
        ->and((float) $rows[1][2])->toBe(1200000.0)
        ->and($rows[2][0])->toBe('1.2')
        ->and((float) $rows[2][2])->toBe(300000.0);
});

test('manager keuangan bisa membuka halaman audit tetapi ditolak saat export', function () {
    xaAccount();

    $this->actingAs(xaKeuangan())
        ->get(route('cash.audit'))
        ->assertOk();

    $this->actingAs(xaKeuangan())
        ->get(route('exports.download', ['subject' => 'audit_monthly']))
        ->assertForbidden();

    $this->actingAs(xaKeuangan())
        ->get(route('exports.download', ['subject' => 'audit_categories']))
        ->assertForbidden();
});

test('role lain ditolak mengekspor audit', function (string $role, string $division) {
    xaAccount();

    $user = User::factory()->create(['role' => $role, 'division' => $division, 'is_active' => true]);

    $this->actingAs($user)
        ->get(route('exports.download', ['subject' => 'audit_monthly']))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('exports.download', ['subject' => 'audit_categories']))
        ->assertForbidden();
})->with([
    'manager operasional' => ['manager', 'operasional'],
    'manager purchasing' => ['manager', 'purchasing'],
    'staf' => ['staf', 'operasional'],
    'admin compro' => ['admin_compro', 'operasional'],
]);
