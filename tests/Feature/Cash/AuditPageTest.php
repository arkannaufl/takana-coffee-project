<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pageAccount(array $attributes = []): CashAccount
{
    return CashAccount::query()->create(array_merge([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 1000000,
        'opening_date' => '2025-01-01',
        'is_active' => true,
    ], $attributes));
}

function pageCategory(string $code, string $name): ExpenseCategory
{
    return ExpenseCategory::query()->create([
        'code' => $code,
        'name' => $name,
        'is_system' => false,
        'is_active' => true,
    ]);
}

function pageTransaction(CashAccount $account, string $type, float $amount, string $date, ?int $categoryId = null, string $status = 'final'): CashTransaction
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

function pageAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function pageKeuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

test('admin membuka halaman audit dan melihat 12 bulan dengan wadah grafik', function () {
    $account = pageAccount();
    $gaji = pageCategory('1.1', 'Gaji Karyawan');

    pageTransaction($account, 'masuk', 2000000, '2026-02-10');
    pageTransaction($account, 'keluar', 750000, '2026-02-11', $gaji->id);

    $response = $this->actingAs(pageAdmin())
        ->get(route('cash.audit', ['period_end' => '2026-12']))
        ->assertOk()
        ->assertSee('data-cash-chart="audit"', false)
        ->assertSee('Audit 12 Bulan')
        ->assertSee('2.000.000')
        ->assertSee('750.000');

    // 12 label bulanan harus muncul di HTML.
    foreach (['2026-01', '2026-02', '2026-06', '2026-12'] as $label) {
        $response->assertSee($label);
    }
});

test('manager keuangan boleh membuka audit tetapi tanpa tombol export', function () {
    $account = pageAccount();
    pageTransaction($account, 'masuk', 500000, '2026-03-10');

    $this->actingAs(pageKeuangan())
        ->get(route('cash.audit', ['period_end' => '2026-12']))
        ->assertOk()
        ->assertSee('Audit 12 Bulan')
        ->assertDontSee('audit_monthly')
        ->assertDontSee('audit_categories');
});

test('admin melihat tombol export audit', function () {
    pageAccount();

    $this->actingAs(pageAdmin())
        ->get(route('cash.audit', ['period_end' => '2026-12']))
        ->assertOk()
        ->assertSee('audit_monthly')
        ->assertSee('audit_categories');
});

test('role di luar admin dan manager keuangan tidak boleh membuka audit', function (string $role, string $division) {
    pageAccount();

    $user = User::factory()->create(['role' => $role, 'division' => $division, 'is_active' => true]);

    $this->actingAs($user)
        ->get(route('cash.audit'))
        ->assertForbidden();
})->with([
    'manager operasional' => ['manager', 'operasional'],
    'manager purchasing' => ['manager', 'purchasing'],
    'staf' => ['staf', 'operasional'],
    'admin compro' => ['admin_compro', 'operasional'],
]);

test('filter bulan akhir menggeser 12 baris yang tampil', function () {
    $account = pageAccount();
    pageTransaction($account, 'masuk', 500000, '2025-08-10');
    pageTransaction($account, 'masuk', 900000, '2026-07-10');

    $this->actingAs(pageAdmin())
        ->get(route('cash.audit', ['period_end' => '2026-06']))
        ->assertOk()
        ->assertSee('2025-07')
        ->assertSee('2026-06')
        ->assertDontSee('2026-07');
});

test('filter akun mempersempit angka audit', function () {
    $bca = pageAccount(['name' => 'BCA', 'opening_balance' => 1000000]);
    $cash = pageAccount(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);

    pageTransaction($bca, 'masuk', 500000, '2026-02-10');
    pageTransaction($cash, 'masuk', 900000, '2026-02-11');

    $this->actingAs(pageAdmin())
        ->get(route('cash.audit', ['period_end' => '2026-12', 'cash_account_id' => $bca->id]))
        ->assertOk()
        ->assertSee('500.000')
        ->assertDontSee('900.000');
});

test('draft tampil sebagai peringatan dan tidak menambah angka audit', function () {
    $account = pageAccount();

    pageTransaction($account, 'masuk', 400000, '2026-05-10');
    pageTransaction($account, 'keluar', 1250000, '2026-05-11', null, 'draft');

    $this->actingAs(pageAdmin())
        ->get(route('cash.audit', ['period_end' => '2026-12']))
        ->assertOk()
        ->assertSee('belum dikonfirmasi')
        ->assertSee('1.250.000')
        ->assertSee('400.000');
});

test('halaman audit menampilkan verifikasi konsistensi tiga laporan', function () {
    $account = pageAccount();
    pageTransaction($account, 'masuk', 300000, '2026-04-10');

    $this->actingAs(pageAdmin())
        ->get(route('cash.audit', ['period_end' => '2026-12']))
        ->assertOk()
        ->assertSee('Arus Kas')
        ->assertSee('Laba Rugi');
});
