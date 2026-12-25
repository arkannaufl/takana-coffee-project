<?php

use App\Models\ActivityLog;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\PurchaseRequest;
use App\Models\User;

function txAccount(array $attributes = []): CashAccount
{
    return CashAccount::query()->create(array_merge([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 5000000,
        'opening_date' => '2026-01-01',
        'is_active' => true,
    ], $attributes));
}

function txCategory(array $attributes = []): ExpenseCategory
{
    return ExpenseCategory::query()->create(array_merge([
        'code' => '1.1',
        'name' => 'Gaji Karyawan',
        'is_system' => false,
        'is_active' => true,
    ], $attributes));
}

function txKeuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function txAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

test('manager keuangan mencatat kas keluar dan tersimpan final tanpa source', function () {
    $manager = txKeuangan();
    $account = txAccount();
    $category = txCategory();

    $this->actingAs($manager)->post(route('cash.transactions.store'), [
        'date' => '2026-12-20',
        'type' => 'keluar',
        'cash_account_id' => $account->id,
        'expense_category_id' => $category->id,
        'amount' => 150000,
        'note' => 'Beli gas',
    ])->assertRedirect(route('manager.cash.index'));

    $transaction = CashTransaction::query()->sole();

    expect($transaction->status->value)->toBe('final')
        ->and($transaction->source_type)->toBeNull()
        ->and($transaction->source_id)->toBeNull()
        ->and($transaction->created_by)->toBe($manager->id)
        ->and($transaction->confirmed_by)->toBeNull()
        ->and($transaction->confirmed_at)->toBeNull();

    $log = ActivityLog::query()
        ->where('subject_type', CashTransaction::class)
        ->where('subject_id', $transaction->id)
        ->where('action', 'create')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($manager->id);
});

test('kas masuk dengan kategori ditolak', function () {
    $account = txAccount();
    $category = txCategory();

    $this->actingAs(txKeuangan())->post(route('cash.transactions.store'), [
        'date' => '2026-12-20',
        'type' => 'masuk',
        'cash_account_id' => $account->id,
        'expense_category_id' => $category->id,
        'amount' => 500000,
    ])->assertSessionHasErrors('expense_category_id');

    expect(CashTransaction::query()->count())->toBe(0);
});

test('kas keluar tanpa kategori ditolak', function () {
    $account = txAccount();

    $this->actingAs(txKeuangan())->post(route('cash.transactions.store'), [
        'date' => '2026-12-20',
        'type' => 'keluar',
        'cash_account_id' => $account->id,
        'amount' => 500000,
    ])->assertSessionHasErrors('expense_category_id');

    expect(CashTransaction::query()->count())->toBe(0);
});

test('nominal nol atau negatif ditolak', function () {
    $account = txAccount();

    foreach ([0, -1000] as $amount) {
        $this->actingAs(txKeuangan())->post(route('cash.transactions.store'), [
            'date' => '2026-12-20',
            'type' => 'masuk',
            'cash_account_id' => $account->id,
            'amount' => $amount,
        ])->assertSessionHasErrors('amount');
    }

    expect(CashTransaction::query()->count())->toBe(0);
});

test('tanggal setelah hari ini ditolak', function () {
    $account = txAccount();

    $this->actingAs(txKeuangan())->post(route('cash.transactions.store'), [
        'date' => now()->addDay()->toDateString(),
        'type' => 'masuk',
        'cash_account_id' => $account->id,
        'amount' => 100000,
    ])->assertSessionHasErrors('date');
});

test('akun kas nonaktif tidak bisa dipakai transaksi', function () {
    $account = txAccount(['is_active' => false]);

    $this->actingAs(txKeuangan())->post(route('cash.transactions.store'), [
        'date' => '2026-12-20',
        'type' => 'masuk',
        'cash_account_id' => $account->id,
        'amount' => 100000,
    ])->assertSessionHasErrors('cash_account_id');
});

test('admin hanya bisa melihat daftar kas tanpa menulis', function () {
    $admin = txAdmin();
    $account = txAccount();

    $this->actingAs($admin)->get(route('manager.cash.index'))->assertOk();

    $this->actingAs($admin)->post(route('cash.transactions.store'), [
        'date' => '2026-12-20',
        'type' => 'masuk',
        'cash_account_id' => $account->id,
        'amount' => 100000,
    ])->assertForbidden();

    expect(CashTransaction::query()->count())->toBe(0);
});

test('manager purchasing tidak bisa membuka halaman kas', function () {
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);

    $this->actingAs($purchasing)->get(route('manager.cash.index'))->assertForbidden();
});

test('manager keuangan mengubah transaksi manual dan tercatat di log', function () {
    $manager = txKeuangan();
    $account = txAccount();
    $transaction = CashTransaction::query()->create([
        'date' => '2026-12-19',
        'type' => 'masuk',
        'cash_account_id' => $account->id,
        'amount' => 100000,
        'status' => 'final',
        'created_by' => $manager->id,
    ]);

    $this->actingAs($manager)->put(route('cash.transactions.update', $transaction), [
        'date' => '2026-12-19',
        'type' => 'masuk',
        'cash_account_id' => $account->id,
        'amount' => 175000,
    ])->assertRedirect(route('manager.cash.index'));

    expect((float) $transaction->fresh()->amount)->toBe(175000.0);

    $log = ActivityLog::query()
        ->where('subject_type', CashTransaction::class)
        ->where('subject_id', $transaction->id)
        ->where('action', 'update')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and((float) $log->old_values['amount'])->toBe(100000.0)
        ->and((float) $log->new_values['amount'])->toBe(175000.0);
});

test('transaksi dari penerimaan barang tidak bisa diubah maupun dihapus', function () {
    $manager = txKeuangan();
    $account = txAccount();
    $category = txCategory(['code' => '1.2', 'name' => 'Beli Barang', 'is_system' => true]);

    $transaction = CashTransaction::query()->create([
        'date' => '2026-12-19',
        'type' => 'keluar',
        'cash_account_id' => $account->id,
        'expense_category_id' => $category->id,
        'amount' => 250000,
        'status' => 'draft',
        'source_type' => (new PurchaseRequest)->getMorphClass(),
        'source_id' => 1,
        'created_by' => $manager->id,
    ]);

    // Form ubah kini modal di daftar; penjagaannya diuji lewat aksi simpan.
    $this->actingAs($manager)->put(route('cash.transactions.update', $transaction), [
        'date' => '2026-12-19',
        'type' => 'keluar',
        'cash_account_id' => $account->id,
        'expense_category_id' => $category->id,
        'amount' => 250000,
    ])->assertForbidden();
    $this->actingAs($manager)->delete(route('cash.transactions.destroy', $transaction))->assertForbidden();

    expect(CashTransaction::query()->whereKey($transaction->id)->exists())->toBeTrue();
});

test('manager keuangan menghapus transaksi manual', function () {
    $manager = txKeuangan();
    $account = txAccount();
    $transaction = CashTransaction::query()->create([
        'date' => '2026-12-19',
        'type' => 'masuk',
        'cash_account_id' => $account->id,
        'amount' => 100000,
        'status' => 'final',
        'created_by' => $manager->id,
    ]);

    $this->actingAs($manager)
        ->delete(route('cash.transactions.destroy', $transaction))
        ->assertRedirect(route('manager.cash.index'));

    expect(CashTransaction::query()->whereKey($transaction->id)->exists())->toBeFalse();
});

test('daftar kas memfilter berdasarkan akun dan jenis', function () {
    $manager = txKeuangan();
    $bca = txAccount(['name' => 'BCA']);
    $cash = txAccount(['name' => 'Cash', 'type' => 'cash']);

    CashTransaction::query()->create([
        'date' => '2026-12-18',
        'type' => 'masuk',
        'cash_account_id' => $bca->id,
        'amount' => 900000,
        'status' => 'final',
        'created_by' => $manager->id,
        'note' => 'Setoran penjualan',
    ]);
    CashTransaction::query()->create([
        'date' => '2026-12-18',
        'type' => 'keluar',
        'cash_account_id' => $cash->id,
        'amount' => 50000,
        'status' => 'final',
        'created_by' => $manager->id,
        'note' => 'Beli es',
    ]);

    $response = $this->actingAs($manager)->get(route('manager.cash.index', ['cash_account_id' => $bca->id, 'type' => 'masuk']));

    $response->assertOk()
        ->assertSee('Setoran penjualan')
        ->assertDontSee('Beli es');
});

test('export kas menghormati filter akun dan jenis', function () {
    $manager = txKeuangan();
    $bca = txAccount(['name' => 'BCA']);
    $cash = txAccount(['name' => 'Cash', 'type' => 'cash']);

    CashTransaction::query()->create([
        'date' => '2026-12-18',
        'type' => 'masuk',
        'cash_account_id' => $bca->id,
        'amount' => 900000,
        'status' => 'final',
        'created_by' => $manager->id,
        'note' => 'Setoran penjualan',
    ]);
    CashTransaction::query()->create([
        'date' => '2026-12-18',
        'type' => 'keluar',
        'cash_account_id' => $cash->id,
        'amount' => 50000,
        'status' => 'final',
        'created_by' => $manager->id,
        'note' => 'Beli es',
    ]);

    $response = $this->actingAs($manager)->get(route('exports.download', [
        'subject' => 'cash_transactions',
        'cash_account_id' => $bca->id,
        'type' => 'masuk',
    ]));

    $response->assertOk();

    $rows = readXlsxRows($response);
    $body = array_slice($rows, 1);

    expect($body)->toHaveCount(1)
        ->and($body[0][2])->toBe('BCA')
        ->and($body[0][7])->toBe('Setoran penjualan');
});
