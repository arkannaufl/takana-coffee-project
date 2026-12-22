<?php

use App\Models\ActivityLog;
use App\Models\CashAccount;
use App\Models\User;

function cashAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function cashManager(string $division = 'keuangan'): User
{
    return User::factory()->create(['role' => 'manager', 'division' => $division, 'is_active' => true]);
}

test('admin membuat akun kas dan tercatat di activity log', function () {
    $admin = cashAdmin();

    $this->actingAs($admin)->post(route('cash.accounts.store'), [
        'name' => 'Bank Mandiri',
        'type' => 'bank',
        'opening_balance' => 2500000,
        'opening_date' => '2026-12-01',
        'is_active' => true,
    ])->assertRedirect(route('cash.accounts.index'));

    $account = CashAccount::query()->where('name', 'Bank Mandiri')->firstOrFail();

    expect((float) $account->opening_balance)->toBe(2500000.0)
        ->and($account->is_active)->toBeTrue();

    $log = ActivityLog::query()
        ->where('subject_type', CashAccount::class)
        ->where('subject_id', $account->id)
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->action)->toBe('create')
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->new_values['name'])->toBe('Bank Mandiri');
});

test('manager keuangan melihat akun kas tetapi tidak boleh membuat', function () {
    $manager = cashManager('keuangan');

    $this->actingAs($manager)->get(route('cash.accounts.index'))->assertOk();

    $this->actingAs($manager)->post(route('cash.accounts.store'), [
        'name' => 'Bank Tidak Boleh',
        'type' => 'bank',
        'opening_balance' => 1000,
        'opening_date' => '2026-12-01',
        'is_active' => true,
    ])->assertForbidden();

    expect(CashAccount::query()->where('name', 'Bank Tidak Boleh')->exists())->toBeFalse();
});

test('manager di luar divisi keuangan tidak bisa membuka akun kas', function () {
    foreach (['operasional', 'purchasing'] as $division) {
        $this->actingAs(cashManager($division))
            ->get(route('cash.accounts.index'))
            ->assertForbidden();
    }
});

test('nama akun kas duplikat ditolak', function () {
    CashAccount::query()->create([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 0,
        'opening_date' => '2026-12-01',
        'is_active' => true,
    ]);

    $this->actingAs(cashAdmin())->post(route('cash.accounts.store'), [
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 0,
        'opening_date' => '2026-12-01',
        'is_active' => true,
    ])->assertSessionHasErrors('name');

    expect(CashAccount::query()->where('name', 'BCA')->count())->toBe(1);
});

test('saldo awal negatif ditolak', function () {
    $this->actingAs(cashAdmin())->post(route('cash.accounts.store'), [
        'name' => 'Bank Minus',
        'type' => 'bank',
        'opening_balance' => -1,
        'opening_date' => '2026-12-01',
        'is_active' => true,
    ])->assertSessionHasErrors('opening_balance');

    expect(CashAccount::query()->where('name', 'Bank Minus')->exists())->toBeFalse();
});

test('jenis akun di luar bank dan cash ditolak', function () {
    $this->actingAs(cashAdmin())->post(route('cash.accounts.store'), [
        'name' => 'Dompet Digital',
        'type' => 'ewallet',
        'opening_balance' => 0,
        'opening_date' => '2026-12-01',
        'is_active' => true,
    ])->assertSessionHasErrors('type');
});

test('mengubah saldo awal mencatat nilai lama dan baru', function () {
    $admin = cashAdmin();
    $account = CashAccount::query()->create([
        'name' => 'BRI',
        'type' => 'bank',
        'opening_balance' => 1000000,
        'opening_date' => '2026-12-01',
        'is_active' => true,
    ]);

    $this->actingAs($admin)->put(route('cash.accounts.update', $account), [
        'name' => 'BRI',
        'type' => 'bank',
        'opening_balance' => 1750000,
        'opening_date' => '2026-12-01',
        'is_active' => true,
    ])->assertRedirect(route('cash.accounts.index'));

    $log = ActivityLog::query()
        ->where('subject_type', CashAccount::class)
        ->where('subject_id', $account->id)
        ->where('action', 'update')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and((float) $log->old_values['opening_balance'])->toBe(1000000.0)
        ->and((float) $log->new_values['opening_balance'])->toBe(1750000.0);
});

test('akun kas nonaktif tetap tampil di daftar', function () {
    CashAccount::query()->create([
        'name' => 'Kas Lama',
        'type' => 'cash',
        'opening_balance' => 0,
        'opening_date' => '2026-12-01',
        'is_active' => false,
    ]);

    $this->actingAs(cashAdmin())
        ->get(route('cash.accounts.index'))
        ->assertOk()
        ->assertSee('Kas Lama');
});

test('export akun kas memuat baris akun dan menolak role tanpa wewenang', function () {
    CashAccount::query()->create([
        'name' => 'Bank Ekspor',
        'type' => 'bank',
        'opening_balance' => 500000,
        'opening_date' => '2026-12-01',
        'is_active' => true,
    ]);

    $response = $this->actingAs(cashAdmin())
        ->get(route('exports.download', ['subject' => 'cash_accounts']));

    $response->assertOk();

    $rows = readXlsxRows($response);
    $header = $rows[0];
    $body = array_slice($rows, 1);

    expect($header)->toContain('Nama')
        ->and($header)->toContain('Saldo Awal')
        ->and($body)->toHaveCount(1)
        ->and($body[0][0])->toBe('Bank Ekspor');

    $this->actingAs(cashManager('purchasing'))
        ->get(route('exports.download', ['subject' => 'cash_accounts']))
        ->assertForbidden();
});
