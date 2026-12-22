<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\User;

function categoryAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function categoryManager(string $division = 'keuangan'): User
{
    return User::factory()->create(['role' => 'manager', 'division' => $division, 'is_active' => true]);
}

function seedSystemCategory(): ExpenseCategory
{
    return ExpenseCategory::query()->create([
        'code' => '1.2',
        'name' => 'Beli Barang',
        'is_system' => true,
        'is_active' => true,
    ]);
}

test('manager keuangan membuat kategori pengeluaran', function () {
    $manager = categoryManager('keuangan');

    $this->actingAs($manager)->post(route('cash.categories.store'), [
        'code' => '1.3',
        'name' => 'Listrik & Air',
        'is_active' => true,
    ])->assertRedirect(route('cash.categories.index'));

    $category = ExpenseCategory::query()->where('code', '1.3')->firstOrFail();

    expect($category->name)->toBe('Listrik & Air')
        ->and($category->is_system)->toBeFalse();
});

test('admin tidak boleh membuat kategori pengeluaran', function () {
    $this->actingAs(categoryAdmin())->post(route('cash.categories.store'), [
        'code' => '1.4',
        'name' => 'Sewa',
        'is_active' => true,
    ])->assertForbidden();

    expect(ExpenseCategory::query()->where('code', '1.4')->exists())->toBeFalse();
});

test('admin boleh melihat daftar kategori pengeluaran', function () {
    seedSystemCategory();

    $this->actingAs(categoryAdmin())
        ->get(route('cash.categories.index'))
        ->assertOk()
        ->assertSee('Beli Barang');
});

test('kode kategori duplikat ditolak', function () {
    seedSystemCategory();

    $this->actingAs(categoryManager())->post(route('cash.categories.store'), [
        'code' => '1.2',
        'name' => 'Duplikat',
        'is_active' => true,
    ])->assertSessionHasErrors('code');

    expect(ExpenseCategory::query()->where('code', '1.2')->count())->toBe(1);
});

test('kode kategori harus berpola angka bertitik', function () {
    foreach (['listrik', '1,3', 'A.1', ''] as $invalidCode) {
        $this->actingAs(categoryManager())->post(route('cash.categories.store'), [
            'code' => $invalidCode,
            'name' => 'Kode Salah',
            'is_active' => true,
        ])->assertSessionHasErrors('code');
    }

    expect(ExpenseCategory::query()->count())->toBe(0);
});

test('kategori sistem tidak boleh diganti kodenya', function () {
    $category = seedSystemCategory();

    $this->actingAs(categoryManager())->put(route('cash.categories.update', $category), [
        'code' => '9.9',
        'name' => 'Beli Barang',
        'is_active' => true,
    ])->assertSessionHasErrors('code');

    expect($category->fresh()->code)->toBe('1.2');
});

test('kategori sistem tidak boleh dinonaktifkan', function () {
    $category = seedSystemCategory();

    $this->actingAs(categoryManager())->put(route('cash.categories.update', $category), [
        'code' => '1.2',
        'name' => 'Beli Barang Revisi',
        'is_active' => false,
    ])->assertSessionHasErrors('is_active');

    $fresh = $category->fresh();

    expect($fresh->is_active)->toBeTrue()
        ->and($fresh->name)->toBe('Beli Barang');
});

test('kategori sistem boleh diubah namanya', function () {
    $category = seedSystemCategory();

    $this->actingAs(categoryManager())->put(route('cash.categories.update', $category), [
        'code' => '1.2',
        'name' => 'Beli Barang & Bahan',
        'is_active' => true,
    ])->assertRedirect(route('cash.categories.index'));

    expect($category->fresh()->name)->toBe('Beli Barang & Bahan');
});

test('kategori sistem tidak bisa dihapus lewat jalur mana pun', function () {
    $category = seedSystemCategory();

    $this->actingAs(categoryManager())
        ->delete(route('cash.categories.destroy', $category))
        ->assertRedirect();

    expect(ExpenseCategory::query()->whereKey($category->id)->exists())->toBeTrue();
});

test('kategori non sistem yang sudah dipakai transaksi tidak bisa dihapus', function () {
    $manager = categoryManager();
    $account = CashAccount::query()->create([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 0,
        'opening_date' => '2026-12-01',
        'is_active' => true,
    ]);
    $category = ExpenseCategory::query()->create([
        'code' => '2.1',
        'name' => 'Operasional Harian',
        'is_system' => false,
        'is_active' => true,
    ]);

    CashTransaction::query()->create([
        'date' => '2026-12-20',
        'type' => 'keluar',
        'cash_account_id' => $account->id,
        'expense_category_id' => $category->id,
        'amount' => 50000,
        'status' => 'final',
        'created_by' => $manager->id,
    ]);

    $this->actingAs($manager)
        ->delete(route('cash.categories.destroy', $category))
        ->assertRedirect();

    expect(ExpenseCategory::query()->whereKey($category->id)->exists())->toBeTrue();
});

test('kategori non sistem tanpa pemakaian bisa dihapus', function () {
    $category = ExpenseCategory::query()->create([
        'code' => '2.2',
        'name' => 'Kategori Sementara',
        'is_system' => false,
        'is_active' => true,
    ]);

    $this->actingAs(categoryManager())
        ->delete(route('cash.categories.destroy', $category))
        ->assertRedirect(route('cash.categories.index'));

    expect(ExpenseCategory::query()->whereKey($category->id)->exists())->toBeFalse();
});

test('export kategori memuat kolom sistem dan menolak role tanpa wewenang', function () {
    seedSystemCategory();

    $response = $this->actingAs(categoryManager())
        ->get(route('exports.download', ['subject' => 'expense_categories']));

    $response->assertOk();

    $rows = readXlsxRows($response);

    expect($rows[0])->toContain('Kode')
        ->and($rows[0])->toContain('Sistem')
        ->and($rows[1][0])->toBe('1.2')
        ->and($rows[1][2])->toBe('Ya');

    $this->actingAs(categoryManager('operasional'))
        ->get(route('exports.download', ['subject' => 'expense_categories']))
        ->assertForbidden();
});
