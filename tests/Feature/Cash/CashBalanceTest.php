<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\User;
use App\Support\CashBalance;
use Illuminate\Support\Carbon;

function balanceAccount(array $attributes = []): CashAccount
{
    return CashAccount::query()->create(array_merge([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 1000000,
        'opening_date' => '2026-01-01',
        'is_active' => true,
    ], $attributes));
}

function balanceTransaction(CashAccount $account, string $type, float $amount, string $date, string $status = 'final'): CashTransaction
{
    $user = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

    return CashTransaction::query()->create([
        'date' => $date,
        'type' => $type,
        'cash_account_id' => $account->id,
        'expense_category_id' => null,
        'amount' => $amount,
        'status' => $status,
        'created_by' => $user->id,
    ]);
}

test('saldo akun dimulai dari saldo awal', function () {
    $account = balanceAccount();

    expect(CashBalance::balanceFor($account->id))->toBe('1000000.00');
});

test('saldo akun menjumlahkan masuk final dan mengurangi keluar final', function () {
    $account = balanceAccount();

    balanceTransaction($account, 'masuk', 500000, '2026-01-05');
    balanceTransaction($account, 'keluar', 200000, '2026-01-06');

    expect(CashBalance::balanceFor($account->id))->toBe('1300000.00');
});

test('transaksi draft tidak masuk saldo', function () {
    $account = balanceAccount();

    balanceTransaction($account, 'keluar', 400000, '2026-01-07', 'draft');

    expect(CashBalance::balanceFor($account->id))->toBe('1000000.00');
});

test('saldo sampai tanggal tertentu hanya memuat transaksi sampai tanggal itu', function () {
    $account = balanceAccount();

    balanceTransaction($account, 'masuk', 500000, '2026-01-05');
    balanceTransaction($account, 'keluar', 200000, '2026-02-10');

    expect(CashBalance::balanceFor($account->id, Carbon::parse('2026-01-31')))->toBe('1500000.00')
        ->and(CashBalance::balanceFor($account->id, Carbon::parse('2026-01-05')))->toBe('1500000.00')
        ->and(CashBalance::balanceFor($account->id, Carbon::parse('2026-01-04')))->toBe('1000000.00');
});

test('saldo awal tidak dihitung sebelum tanggal saldo awal', function () {
    $account = balanceAccount(['opening_date' => '2026-03-01', 'opening_balance' => 750000]);

    expect(CashBalance::balanceFor($account->id, Carbon::parse('2026-02-28')))->toBe('0.00')
        ->and(CashBalance::balanceFor($account->id, Carbon::parse('2026-03-01')))->toBe('750000.00');
});

test('ringkasan saldo memuat masuk keluar dan saldo per akun aktif', function () {
    $bca = balanceAccount(['name' => 'BCA']);
    $cash = balanceAccount(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 250000, 'opening_date' => '2026-01-01']);
    $inactive = balanceAccount(['name' => 'Akun Lama', 'is_active' => false]);

    balanceTransaction($bca, 'masuk', 500000, '2026-01-05');
    balanceTransaction($bca, 'keluar', 200000, '2026-01-06');
    balanceTransaction($cash, 'keluar', 50000, '2026-01-06');

    $summary = CashBalance::summary();

    expect($summary)->toHaveKey($bca->id)
        ->and($summary)->toHaveKey($cash->id)
        ->and($summary)->not->toHaveKey($inactive->id)
        ->and($summary[$bca->id]['masuk'])->toBe('500000.00')
        ->and($summary[$bca->id]['keluar'])->toBe('200000.00')
        ->and($summary[$bca->id]['saldo'])->toBe('1300000.00')
        ->and($summary[$cash->id]['saldo'])->toBe('200000.00');
});

test('ringkasan saldo menghormati batas tanggal', function () {
    $account = balanceAccount();

    balanceTransaction($account, 'masuk', 500000, '2026-01-05');
    balanceTransaction($account, 'keluar', 200000, '2026-02-10');

    $summary = CashBalance::summary(Carbon::parse('2026-01-31'));

    expect($summary[$account->id]['masuk'])->toBe('500000.00')
        ->and($summary[$account->id]['keluar'])->toBe('0.00')
        ->and($summary[$account->id]['saldo'])->toBe('1500000.00');
});
