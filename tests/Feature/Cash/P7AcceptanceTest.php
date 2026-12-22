<?php

use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\AuditQuery;
use App\Support\CashBalance;
use App\Support\CashFlowQuery;
use App\Support\ProfitLossQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Tanggal dipaku supaya jendela 12 bulan tidak bergeser mengikuti hari ujian.
    Carbon::setTestNow('2026-12-15 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function p7Admin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function p7Keuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function p7Account(): CashAccount
{
    return CashAccount::query()->create([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 2000000,
        'opening_date' => '2025-01-01',
        'is_active' => true,
    ]);
}

function p7Transaction(CashAccount $account, string $type, float $amount, string $date, array $extra = []): CashTransaction
{
    $user = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

    return CashTransaction::query()->create(array_merge([
        'date' => $date,
        'type' => $type,
        'cash_account_id' => $account->id,
        'amount' => $amount,
        'status' => 'final',
        'created_by' => $user->id,
    ], $extra));
}

function p7Request(array $query): Request
{
    return Request::create('/cash/audit', 'GET', $query);
}

test('satu alur penuh P7: audit konsisten dengan arus kas dan laba rugi', function () {
    $admin = p7Admin();
    $keuangan = p7Keuangan();
    $account = p7Account();

    $gaji = ExpenseCategory::query()->create(['code' => '1.1', 'name' => 'Gaji Karyawan', 'is_system' => false, 'is_active' => true]);
    $beli = ExpenseCategory::query()->create(['code' => '1.2', 'name' => 'Beli Barang', 'is_system' => false, 'is_active' => true]);

    // Mutasi tersebar 12 bulan; Agustus sengaja kosong.
    p7Transaction($account, 'masuk', 5000000, '2026-01-05');
    p7Transaction($account, 'keluar', 1200000, '2026-02-10', ['expense_category_id' => $gaji->id]);
    p7Transaction($account, 'masuk', 1750000, '2026-03-20');
    p7Transaction($account, 'keluar', 450000, '2026-04-02', ['expense_category_id' => $beli->id]);
    p7Transaction($account, 'masuk', 900000, '2026-05-15');
    p7Transaction($account, 'keluar', 300000, '2026-06-11', ['expense_category_id' => $beli->id]);
    p7Transaction($account, 'masuk', 2100000, '2026-07-08');
    p7Transaction($account, 'masuk', 640000, '2026-09-19');
    p7Transaction($account, 'keluar', 980000, '2026-10-23', ['expense_category_id' => $gaji->id]);
    p7Transaction($account, 'masuk', 1300000, '2026-11-30');
    p7Transaction($account, 'keluar', 210000, '2026-12-04', ['expense_category_id' => $beli->id]);

    // Draft dari penerimaan barang: tidak boleh masuk angka audit.
    $branch = Branch::factory()->create();

    $purchase = PurchaseRequest::query()->create([
        'code' => PurchaseRequest::nextCode(),
        'branch_id' => $branch->id,
        'requested_by' => $keuangan->id,
        'status' => 'diterima',
        'total_requested' => 500000,
        'total_approved' => 500000,
        'needed_at' => '2026-05-10',
        'submitted_at' => '2026-05-10 08:00:00',
        'received_at' => '2026-05-12 09:00:00',
    ]);

    $draft = p7Transaction($account, 'keluar', 500000, '2026-05-12', [
        'status' => 'draft',
        'expense_category_id' => $beli->id,
        'source_type' => $purchase->getMorphClass(),
        'source_id' => $purchase->id,
    ]);

    $query = ['period_end' => '2026-12'];
    $window = AuditQuery::window(p7Request($query));
    $monthly = AuditQuery::monthly(p7Request($query));

    // 1. Halaman audit: 200, 12 baris, Agustus kosong bernilai nol.
    $this->actingAs($admin)->get(route('cash.audit', $query))->assertOk()->assertSee('Audit 12 Bulan');

    expect($monthly['rows'])->toHaveCount(12)
        ->and($monthly['rows'][0]['label'])->toBe('2026-01')
        ->and($monthly['rows'][11]['label'])->toBe('2026-12')
        ->and($monthly['rows'][7]['label'])->toBe('2026-08')
        ->and($monthly['rows'][7]['masuk'])->toBe('0.00')
        ->and($monthly['rows'][7]['keluar'])->toBe('0.00')
        ->and($monthly['rows'][7]['net'])->toBe('0.00');

    // 2. Tiga laporan: angka sama persis, bukan mirip.
    $flowTotals = CashFlowQuery::totals(CashFlowQuery::build(p7Request([
        'from' => $window['start'],
        'to' => $window['end'],
    ])));
    $pl = ProfitLossQuery::build(p7Request([
        'from' => $window['start'],
        'to' => $window['end'],
        'period' => 'bulanan',
    ]));

    expect($monthly['totals']['masuk'])->toBe($flowTotals['masuk'])
        ->and($monthly['totals']['keluar'])->toBe($flowTotals['keluar'])
        ->and($monthly['totals']['masuk'])->toBe($pl['income'])
        ->and($monthly['totals']['keluar'])->toBe($pl['expense'])
        ->and($monthly['totals']['net'])->toBe($pl['net']);

    $consistency = AuditQuery::consistency(p7Request($query));

    expect($consistency['cash_flow']['masuk'])->toBe($monthly['totals']['masuk'])
        ->and($consistency['cash_flow']['keluar'])->toBe($monthly['totals']['keluar'])
        ->and($consistency['profit_loss']['net'])->toBe($monthly['totals']['net']);

    // 3. Saldo per akun menyambung CashBalance.
    $byAccount = AuditQuery::byAccount(p7Request($query));

    expect($byAccount)->toHaveCount(1)
        ->and($byAccount[0]['saldo_akhir'])->toBe(CashBalance::balanceFor($account->id, Carbon::parse($window['end'])));

    // 4. Draft terlihat terpisah, nominalnya tidak masuk audit.
    $drafts = AuditQuery::drafts(p7Request($query));

    expect($drafts['count'])->toBe(1)
        ->and($drafts['total'])->toBe('500000.00')
        // Mei hanya berisi pemasukan 900.000; draft 500.000 tidak mengurangi.
        ->and($monthly['rows'][4]['keluar'])->toBe('0.00')
        ->and($monthly['rows'][4]['masuk'])->toBe('900000.00');

    // 5. Manager keuangan konfirmasi draft -> angka bulan terkait naik tepat.
    $beforeMei = $monthly['rows'][4]['net'];
    $beforeTotals = $monthly['totals'];

    $this->actingAs($keuangan)
        ->post(route('cash.drafts.confirm', $draft))
        ->assertRedirect(route('cash.drafts.index'));

    expect($draft->fresh()->status->value)->toBe('final');

    $afterMonthly = AuditQuery::monthly(p7Request($query));

    expect($afterMonthly['rows'][4]['keluar'])->toBe('500000.00')
        ->and((float) $afterMonthly['rows'][4]['net'])->toBe((float) $beforeMei - 500000.0)
        ->and((float) $afterMonthly['totals']['keluar'])->toBe((float) $beforeTotals['keluar'] + 500000.0)
        ->and((float) $afterMonthly['totals']['net'])->toBe((float) $beforeTotals['net'] - 500000.0)
        ->and(AuditQuery::drafts(p7Request($query))['count'])->toBe(0);

    $afterConsistency = AuditQuery::consistency(p7Request($query));

    expect($afterConsistency['cash_flow']['keluar'])->toBe($afterMonthly['totals']['keluar'])
        ->and($afterConsistency['profit_loss']['net'])->toBe($afterMonthly['totals']['net']);

    // 6. Manager keuangan: halaman boleh, export ditolak.
    $this->actingAs($keuangan)
        ->get(route('cash.audit', $query))
        ->assertOk()
        ->assertDontSee('audit_monthly')
        ->assertDontSee('audit_categories');

    $this->actingAs($keuangan)
        ->get(route('exports.download', ['subject' => 'audit_monthly'] + $query))
        ->assertForbidden();

    $this->actingAs($keuangan)
        ->get(route('exports.download', ['subject' => 'audit_categories'] + $query))
        ->assertForbidden();

    // 7. Manager purchasing dan operasional: halaman dan export ditolak.
    foreach ([['manager', 'purchasing'], ['manager', 'operasional']] as [$role, $division]) {
        $outsider = User::factory()->create(['role' => $role, 'division' => $division, 'is_active' => true]);

        $this->actingAs($outsider)->get(route('cash.audit', $query))->assertForbidden();
        $this->actingAs($outsider)->get(route('exports.download', ['subject' => 'audit_monthly'] + $query))->assertForbidden();
    }

    // 8. Export admin: 13 baris, total sama dengan kartu ringkasan.
    $rows = readXlsxRows($this->actingAs($admin)->get(route('exports.download', ['subject' => 'audit_monthly'] + $query)));

    expect($rows)->toHaveCount(13)
        ->and((float) $rows[1][1])->toBe(5000000.0)
        ->and((float) $rows[12][2])->toBe(210000.0);

    $fileMasuk = 0.0;
    $fileKeluar = 0.0;

    foreach (array_slice($rows, 1) as $row) {
        $fileMasuk += (float) $row[1];
        $fileKeluar += (float) $row[2];
    }

    expect(number_format($fileMasuk, 2, '.', ''))->toBe($afterMonthly['totals']['masuk'])
        ->and(number_format($fileKeluar, 2, '.', ''))->toBe($afterMonthly['totals']['keluar']);
});
