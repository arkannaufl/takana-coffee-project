<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\User;
use App\Support\AuditQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function fixBca(): CashAccount
{
    return CashAccount::query()->create([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 1000000,
        'opening_date' => '2025-01-01',
        'is_active' => true,
    ]);
}

function fixCashAccount(): CashAccount
{
    return CashAccount::query()->create([
        'name' => 'Cash',
        'type' => 'cash',
        'opening_balance' => 0,
        'opening_date' => '2025-01-01',
        'is_active' => true,
    ]);
}

function fixUser(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function fixTransaction(CashAccount $account, string $type, float $amount, string $date, string $status = 'final'): CashTransaction
{
    return CashTransaction::query()->create([
        'date' => $date,
        'type' => $type,
        'cash_account_id' => $account->id,
        'amount' => $amount,
        'status' => $status,
        'created_by' => fixUser()->id,
    ]);
}

test('filter akun tidak membuat verifikasi konsistensi hijau padahal laba rugi beda', function () {
    Carbon::setTestNow('2026-12-15 10:00:00');

    $bca = fixBca();
    fixCashAccount();

    fixTransaction($bca, 'masuk', 500000, '2026-02-10');

    // Transaksi di akun lain: audit terfilter harus mengabaikannya.
    fixTransaction(CashAccount::query()->where('name', 'Cash')->sole(), 'masuk', 900000, '2026-02-11');

    $request = Request::create('/cash/audit', 'GET', ['period_end' => '2026-12', 'cash_account_id' => $bca->id]);

    $monthly = AuditQuery::monthly($request);
    $consistency = AuditQuery::consistency($request);

    expect($monthly['totals']['masuk'])->toBe('500000.00')
        // Laba rugi tidak punya filter akun: pembanding harus ikut menyaring,
        // bukan membandingkan seluruh akun lalu membuat banner merah.
        ->and($consistency['profit_loss']['net'])->toBe('500000.00')
        ->and($consistency['profit_loss']['income'] ?? $consistency['profit_loss']['net'])->toBe('500000.00')
        ->and($consistency['cash_flow']['masuk'])->toBe('500000.00');
});

test('verifikasi konsistensi tetap hijau setelah draft dikonfirmasi pada akun terfilter', function () {
    Carbon::setTestNow('2026-12-15 10:00:00');

    $bca = fixBca();
    $cash = fixCashAccount();
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

    fixTransaction($bca, 'masuk', 500000, '2026-02-10');

    $draft = CashTransaction::query()->create([
        'date' => '2026-02-12',
        'type' => 'keluar',
        'cash_account_id' => $bca->id,
        'amount' => 200000,
        'status' => 'draft',
        'created_by' => $keuangan->id,
    ]);

    // Kebisingan di akun lain tidak boleh memerahkan pembanding.
    fixTransaction($cash, 'keluar', 400000, '2026-02-13');

    $this->actingAs($keuangan)->post(route('cash.drafts.confirm', $draft))->assertRedirect();

    $request = Request::create('/cash/audit', 'GET', ['period_end' => '2026-12', 'cash_account_id' => $bca->id]);

    $monthly = AuditQuery::monthly($request);
    $consistency = AuditQuery::consistency($request);

    expect($monthly['totals']['keluar'])->toBe('200000.00')
        ->and($consistency['profit_loss']['net'])->toBe('300000.00')
        ->and($monthly['totals']['net'])->toBe('300000.00');
});

test('monthly tidak menjalankan satu query saldo per bulan', function () {
    Carbon::setTestNow('2026-12-15 10:00:00');

    $bca = fixBca();
    fixTransaction($bca, 'masuk', 100000, '2026-03-10');

    $request = Request::create('/cash/audit', 'GET', ['period_end' => '2026-12']);

    DB::enableQueryLog();
    AuditQuery::monthly($request);
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    // 1 query mutasi + 1 query akun aktif + 2 query saldo (awal & akhir jendela).
    expect($count)->toBeLessThanOrEqual(6);
});
