<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Support\AuditQuery;
use App\Support\CashBalance;
use App\Support\CashFlowQuery;
use App\Support\ProfitLossQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function auditAccount(array $attributes = []): CashAccount
{
    return CashAccount::query()->create(array_merge([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 1000000,
        'opening_date' => '2025-01-01',
        'is_active' => true,
    ], $attributes));
}

function auditCategory(string $code, string $name): ExpenseCategory
{
    return ExpenseCategory::query()->create([
        'code' => $code,
        'name' => $name,
        'is_system' => false,
        'is_active' => true,
    ]);
}

function auditUser(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function auditTransaction(CashAccount $account, string $type, float $amount, string $date, ?int $categoryId = null, string $status = 'final'): CashTransaction
{
    return CashTransaction::query()->create([
        'date' => $date,
        'type' => $type,
        'cash_account_id' => $account->id,
        'expense_category_id' => $categoryId,
        'amount' => $amount,
        'status' => $status,
        'created_by' => auditUser()->id,
    ]);
}

function auditRequest(array $query = []): Request
{
    return Request::create('/cash/audit', 'GET', $query);
}

test('audit selalu menghasilkan 12 baris bulanan termasuk bulan tanpa mutasi', function () {
    $account = auditAccount();

    // 14 bulan data: 2025-11 dan 2025-12 di luar jendela default 2026-01..2026-12
    auditTransaction($account, 'masuk', 100000, '2025-11-10');
    auditTransaction($account, 'masuk', 100000, '2025-12-10');
    auditTransaction($account, 'masuk', 500000, '2026-01-10');
    auditTransaction($account, 'keluar', 200000, '2026-02-10');
    // 2026-03 sengaja kosong
    auditTransaction($account, 'masuk', 300000, '2026-04-10');
    auditTransaction($account, 'masuk', 100000, '2026-12-10');

    $result = AuditQuery::monthly(auditRequest(['period_end' => '2026-12']));

    expect($result['rows'])->toHaveCount(12)
        ->and($result['rows'][0]['label'])->toBe('2026-01')
        ->and($result['rows'][11]['label'])->toBe('2026-12')
        ->and($result['window']['start'])->toBe('2026-01-01')
        ->and($result['window']['end'])->toBe('2026-12-31');

    $maret = $result['rows'][2];

    expect($maret['label'])->toBe('2026-03')
        ->and($maret['masuk'])->toBe('0.00')
        ->and($maret['keluar'])->toBe('0.00')
        ->and($maret['net'])->toBe('0.00');

    expect($result['rows'][0]['masuk'])->toBe('500000.00')
        ->and($result['rows'][1]['keluar'])->toBe('200000.00')
        ->and($result['rows'][1]['net'])->toBe('-200000.00');

    // total = jumlah 12 baris, bukan query kedua
    expect($result['totals']['masuk'])->toBe('900000.00')
        ->and($result['totals']['keluar'])->toBe('200000.00')
        ->and($result['totals']['net'])->toBe('700000.00');
});

test('jendela audit bergeser mengikuti bulan akhir yang dipilih', function () {
    $account = auditAccount();

    auditTransaction($account, 'masuk', 100000, '2025-06-10');
    auditTransaction($account, 'masuk', 250000, '2026-06-10');
    auditTransaction($account, 'masuk', 900000, '2026-07-10');

    $result = AuditQuery::monthly(auditRequest(['period_end' => '2026-06']));

    expect($result['rows'])->toHaveCount(12)
        ->and($result['rows'][0]['label'])->toBe('2025-07')
        ->and($result['rows'][11]['label'])->toBe('2026-06')
        ->and($result['window']['start'])->toBe('2025-07-01')
        ->and($result['window']['end'])->toBe('2026-06-30')
        ->and($result['totals']['masuk'])->toBe('250000.00');

    $labels = array_column($result['rows'], 'label');

    expect($labels)->not->toContain('2026-07')
        ->and($labels)->not->toContain('2025-06');
});

test('bulan akhir tidak sah atau masa depan jatuh ke bulan berjalan', function () {
    auditAccount();

    $sekarang = now()->format('Y-m');

    foreach (['2026-13', 'bukan-bulan', now()->addYear()->format('Y-m')] as $periodEnd) {
        $result = AuditQuery::monthly(auditRequest(['period_end' => $periodEnd]));

        expect($result['rows'])->toHaveCount(12)
            ->and($result['rows'][11]['label'])->toBe($sekarang);
    }
});

test('draft tidak masuk angka audit tetapi terlihat sebagai draft belum dikonfirmasi', function () {
    $account = auditAccount();

    auditTransaction($account, 'masuk', 500000, '2026-05-10');
    auditTransaction($account, 'keluar', 700000, '2026-05-11', null, 'draft');
    auditTransaction($account, 'keluar', 300000, '2025-01-11', null, 'draft');

    $result = AuditQuery::monthly(auditRequest(['period_end' => '2026-12']));

    expect($result['totals']['keluar'])->toBe('0.00')
        ->and($result['totals']['masuk'])->toBe('500000.00');

    $drafts = AuditQuery::drafts(auditRequest(['period_end' => '2026-12']));

    expect($drafts['count'])->toBe(1)
        ->and($drafts['total'])->toBe('700000.00');
});

test('pengeluaran audit per kategori hanya final dan urut menurun', function () {
    $account = auditAccount();
    $gaji = auditCategory('1.1', 'Gaji Karyawan');
    $beli = auditCategory('1.2', 'Beli Barang');
    auditCategory('1.3', 'Tanpa Transaksi');

    auditTransaction($account, 'keluar', 1200000, '2026-02-10', $gaji->id);
    auditTransaction($account, 'keluar', 300000, '2026-03-10', $beli->id);
    auditTransaction($account, 'keluar', 900000, '2026-04-10', $beli->id);
    auditTransaction($account, 'keluar', 5000000, '2026-05-10', $gaji->id, 'draft');
    auditTransaction($account, 'keluar', 8000000, '2025-01-10', $gaji->id);

    $rows = AuditQuery::byCategory(auditRequest(['period_end' => '2026-12']));

    expect($rows)->toHaveCount(2)
        ->and($rows[0]['code'])->toBe('1.1')
        ->and($rows[0]['total'])->toBe('1200000.00')
        ->and($rows[1]['code'])->toBe('1.2')
        ->and($rows[1]['total'])->toBe('1200000.00');
});

test('saldo per akun audit menyambung saldo awal jendela dan cocok dengan CashBalance', function () {
    $bca = auditAccount(['name' => 'BCA', 'opening_balance' => 1000000]);
    $cash = auditAccount(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 250000, 'opening_date' => '2025-01-01']);

    auditTransaction($bca, 'masuk', 400000, '2025-11-10');
    auditTransaction($bca, 'masuk', 600000, '2026-05-10');
    auditTransaction($bca, 'keluar', 150000, '2026-06-10');
    auditTransaction($cash, 'keluar', 50000, '2026-07-10');

    $rows = AuditQuery::byAccount(auditRequest(['period_end' => '2026-12']));

    $bcaRow = collect($rows)->firstWhere('name', 'BCA');
    $cashRow = collect($rows)->firstWhere('name', 'Cash');

    expect($bcaRow['saldo_awal'])->toBe('1400000.00')
        ->and($bcaRow['masuk'])->toBe('600000.00')
        ->and($bcaRow['keluar'])->toBe('150000.00')
        ->and($bcaRow['saldo_akhir'])->toBe('1850000.00')
        ->and($cashRow['saldo_awal'])->toBe('250000.00')
        ->and($cashRow['saldo_akhir'])->toBe('200000.00');

    $akhirJendela = Carbon::parse('2026-12-31');

    expect($bcaRow['saldo_akhir'])->toBe(CashBalance::balanceFor($bca->id, $akhirJendela))
        ->and($cashRow['saldo_akhir'])->toBe(CashBalance::balanceFor($cash->id, $akhirJendela));
});

test('saldo akhir bulanan audit sama dengan CashBalance pada akhir bulan itu', function () {
    $account = auditAccount(['opening_balance' => 500000]);

    auditTransaction($account, 'masuk', 300000, '2026-01-10');
    auditTransaction($account, 'keluar', 100000, '2026-05-10');

    $rows = AuditQuery::monthly(auditRequest(['period_end' => '2026-12']))['rows'];

    expect($rows[0]['saldo_akhir'])->toBe(CashBalance::balanceFor($account->id, Carbon::parse('2026-01-31')))
        ->and($rows[0]['saldo_akhir'])->toBe('800000.00')
        ->and($rows[4]['saldo_akhir'])->toBe('700000.00')
        // Februari tidak ada mutasi: saldo tetap, bukan nol
        ->and($rows[1]['saldo_akhir'])->toBe('800000.00');
});

test('filter akun mempersempit angka audit tanpa mengubah jumlah baris', function () {
    $bca = auditAccount(['name' => 'BCA', 'opening_balance' => 1000000]);
    $cash = auditAccount(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);

    auditTransaction($bca, 'masuk', 500000, '2026-02-10');
    auditTransaction($cash, 'masuk', 900000, '2026-02-11');

    $result = AuditQuery::monthly(auditRequest(['period_end' => '2026-12', 'cash_account_id' => $bca->id]));

    expect($result['rows'])->toHaveCount(12)
        ->and($result['totals']['masuk'])->toBe('500000.00')
        ->and($result['rows'][1]['saldo_akhir'])->toBe('1500000.00')
        ->and(AuditQuery::byCategory(auditRequest(['period_end' => '2026-12', 'cash_account_id' => $cash->id])))->toBe([]);
});

test('angka audit konsisten dengan arus kas dan laba rugi untuk jendela yang sama', function () {
    $account = auditAccount();

    auditTransaction($account, 'masuk', 2000000, '2026-01-10');
    auditTransaction($account, 'keluar', 500000, '2026-03-10');
    auditTransaction($account, 'masuk', 750000, '2026-12-10');
    auditTransaction($account, 'keluar', 250000, '2025-12-10');

    $request = auditRequest(['period_end' => '2026-12']);
    $monthly = AuditQuery::monthly($request)['totals'];
    $consistency = AuditQuery::consistency($request);

    $flowRequest = auditRequest(['period_end' => '2026-12', 'from' => $consistency['window']['start'], 'to' => $consistency['window']['end']]);
    $flowTotals = CashFlowQuery::totals(CashFlowQuery::build($flowRequest));
    $profitLoss = ProfitLossQuery::build($flowRequest);

    expect($consistency['cash_flow']['masuk'])->toBe($monthly['masuk'])
        ->and($consistency['cash_flow']['keluar'])->toBe($monthly['keluar'])
        ->and($consistency['cash_flow']['masuk'])->toBe($flowTotals['masuk'])
        ->and($consistency['cash_flow']['keluar'])->toBe($flowTotals['keluar'])
        ->and($consistency['profit_loss']['income'])->toBe($monthly['masuk'])
        ->and($consistency['profit_loss']['expense'])->toBe($monthly['keluar'])
        ->and($consistency['profit_loss']['net'])->toBe($monthly['net'])
        ->and($consistency['profit_loss']['net'])->toBe($profitLoss['net']);
});

test('wewenang audit mengikuti matriks peran', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $operasional = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $staf = User::factory()->create(['role' => 'staf', 'division' => 'operasional', 'is_active' => true]);
    $compro = User::factory()->create(['role' => 'admin_compro', 'is_active' => true]);

    expect($admin->can('cash.audit'))->toBeTrue()
        ->and($keuangan->can('cash.audit'))->toBeTrue()
        ->and($operasional->can('cash.audit'))->toBeFalse()
        ->and($purchasing->can('cash.audit'))->toBeFalse()
        ->and($staf->can('cash.audit'))->toBeFalse()
        ->and($compro->can('cash.audit'))->toBeFalse();

    expect($admin->can('cash.auditExport'))->toBeTrue()
        ->and($keuangan->can('cash.auditExport'))->toBeFalse()
        ->and($operasional->can('cash.auditExport'))->toBeFalse()
        ->and($purchasing->can('cash.auditExport'))->toBeFalse()
        ->and($staf->can('cash.auditExport'))->toBeFalse()
        ->and($compro->can('cash.auditExport'))->toBeFalse();
});
