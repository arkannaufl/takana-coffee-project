<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\User;
use App\Support\AuditQuery;
use App\Support\CashBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

test('saldo akhir audit tetap sama dengan CashBalance saat ada akun nonaktif', function () {
    Carbon::setTestNow('2026-12-15 10:00:00');

    $aktif = CashAccount::query()->create(['name' => 'BCA', 'type' => 'bank', 'opening_balance' => 1000000, 'opening_date' => '2025-01-01', 'is_active' => true]);
    $mati = CashAccount::query()->create(['name' => 'Lama', 'type' => 'cash', 'opening_balance' => 0, 'opening_date' => '2025-01-01', 'is_active' => false]);

    $u = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

    CashTransaction::query()->create(['date' => '2026-02-10', 'type' => 'masuk', 'cash_account_id' => $aktif->id, 'amount' => 500000, 'status' => 'final', 'created_by' => $u->id]);
    CashTransaction::query()->create(['date' => '2026-02-11', 'type' => 'masuk', 'cash_account_id' => $mati->id, 'amount' => 700000, 'status' => 'final', 'created_by' => $u->id]);

    $req = Request::create('/cash/audit', 'GET', ['period_end' => '2026-12']);
    $m = AuditQuery::monthly($req);

    $saldoCashBalance = 0.0;
    foreach (CashBalance::summary(Carbon::parse('2026-12-31')) as $s) {
        $saldoCashBalance += (float) $s['saldo'];
    }

    // Mutasi akun nonaktif tetap tampil di baris (sama seperti arus kas),
    // tetapi saldo akhir harus sama dengan CashBalance yang hanya akun aktif.
    expect($m['totals']['saldo_akhir'])->toBe(number_format($saldoCashBalance, 2, '.', ''))
        ->and($m['totals']['saldo_akhir'])->toBe('1500000.00')
        ->and($m['totals']['masuk'])->toBe('1200000.00');
});
