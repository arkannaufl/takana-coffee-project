<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function cashUiFixtures(): array
{
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

    $account = CashAccount::query()->create([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 1000000,
        'opening_date' => now()->startOfYear()->toDateString(),
        'is_active' => true,
    ]);

    CashTransaction::query()->create([
        'date' => now()->toDateString(),
        'type' => 'masuk',
        'cash_account_id' => $account->id,
        'amount' => 500000,
        'status' => 'final',
        'created_by' => $manager->id,
        'note' => 'Setoran awal',
    ]);

    return compact('manager', 'account');
}

it('menampilkan kartu total dan baris transaksi kas', function () {
    $data = cashUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('manager.cash.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="cash-totals"')
        ->toContain('data-cash-row=')
        ->toContain('500.000')
        ->toContain('Setoran awal');
});

it('menampilkan arus kas dengan kartu total dan tabel mutasi', function () {
    $data = cashUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('cash.flow'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="cash-flow-totals"')
        ->toContain('data-flow-row=')
        ->toContain('Arus Kas Harian');
});

it('menampilkan rekap audit dengan total dan tabel bulanan', function () {
    $data = cashUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('cash.audit'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-card="cash-audit-totals"')
        ->toContain('data-cash-chart="audit"')
        ->toContain('Rekap Bulanan');
});

it('menampilkan daftar akun kas dengan kolom saldo berjalan', function () {
    $data = cashUiFixtures();

    $html = $this->actingAs($data['manager'])->get(route('cash.accounts.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-account-row=')
        ->toContain('Saldo berjalan')
        ->toContain('BCA');
});

it('membuka modal ubah transaksi dari detail kas', function () {
    $data = cashUiFixtures();
    $transaksi = CashTransaction::query()->firstOrFail();

    $html = $this->actingAs($data['manager'])->get(route('cash.transactions.show', $transaksi))->assertOk()->getContent();

    expect($html)
        ->toContain('data-modal-open="ubah-kas-modal"')
        ->toContain('data-modal="ubah-kas-modal"')
        ->toContain('Ubah Transaksi Kas');
});
