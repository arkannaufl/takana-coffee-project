<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\User;
use Illuminate\Support\Facades\Route;

function menuAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function menuKeuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function menuOperasional(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'is_active' => true]);
}

/**
 * Menu milik fase yang belum dibangun (P8/P9 dan seterusnya).
 * Daftar ini harus menyusut, bukan bertambah.
 */
function menuRoutesBelumAda(): array
{
    return [
        'staff.shift-swaps.index',
        'staff.activity.index',
        'staff.evaluations.index',
        'compro.profile.edit',
        'compro.posts.index',
    ];
}

test('semua route menu yang terdaftar benar-benar ada di luar fase mendatang', function () {
    $missing = [];

    foreach (config('menu') as $group) {
        foreach ($group['items'] as $item) {
            if (in_array($item['route'], menuRoutesBelumAda(), true)) {
                continue;
            }

            if (! Route::has($item['route'])) {
                $missing[] = $item['label'].' ('.$item['route'].')';
            }
        }
    }

    expect($missing)->toBe([]);
});

test('seluruh menu kas menunjuk route yang terdaftar', function () {
    $kasRoutes = collect(config('menu'))
        ->flatMap(fn ($group) => $group['items'])
        ->pluck('route')
        ->filter(fn ($route) => str_starts_with($route, 'cash.') || $route === 'manager.cash.index');

    expect($kasRoutes)->not->toBeEmpty();

    foreach ($kasRoutes as $route) {
        expect(Route::has($route))->toBeTrue();
    }
});

test('tidak ada lagi label menu Kas Kecil', function () {
    $labels = collect(config('menu'))->flatMap(fn ($group) => $group['items'])->pluck('label');

    expect($labels)->not->toContain('Kas Kecil')
        ->and($labels)->toContain('Transaksi Kas');
});

test('manager keuangan melihat seluruh menu kas kecuali laba rugi', function () {
    $response = $this->actingAs(menuKeuangan())->get(route('manager.dashboard'));

    $response->assertOk()
        ->assertSee('Transaksi Kas')
        ->assertSee('Draft Kas')
        ->assertSee('Arus Kas')
        ->assertSee('Akun Kas')
        ->assertSee('Kategori Pengeluaran')
        ->assertDontSee('Laba Rugi')
        ->assertDontSee('Segera hadir');
});

test('admin melihat menu laba rugi', function () {
    $this->actingAs(menuAdmin())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Laba Rugi')
        ->assertSee('Arus Kas')
        ->assertDontSee('Kas Kecil');
});

test('manager operasional tidak melihat menu kas', function () {
    $this->actingAs(menuOperasional())
        ->get(route('manager.dashboard'))
        ->assertOk()
        ->assertDontSee('Transaksi Kas')
        ->assertDontSee('Draft Kas')
        ->assertDontSee('Arus Kas')
        ->assertDontSee('Kategori Pengeluaran');
});

test('dashboard admin menampilkan ringkasan kas hari ini dan tautan arus kas', function () {
    $account = CashAccount::query()->create([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 1000000,
        'opening_date' => '2026-01-01',
        'is_active' => true,
    ]);
    $admin = menuAdmin();

    CashTransaction::query()->create([
        'date' => now()->toDateString(),
        'type' => 'masuk',
        'cash_account_id' => $account->id,
        'amount' => 750000,
        'status' => 'final',
        'created_by' => $admin->id,
    ]);
    CashTransaction::query()->create([
        'date' => now()->toDateString(),
        'type' => 'keluar',
        'cash_account_id' => $account->id,
        'amount' => 250000,
        'status' => 'final',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('750.000')
        ->assertSee('250.000')
        ->assertSee('1.500.000')
        ->assertSee(route('cash.flow'), false);
});
