<?php

use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Item;
use App\Models\User;
use App\Support\PerPage;

it('membatasi ukuran halaman ke pilihan demo', function (int $masukan, int $harapan) {
    $this->get('/login?per_page='.$masukan);

    expect(PerPage::resolve())->toBe($harapan);
})->with([
    'default' => [10, 10],
    'lima' => [5, 5],
    'dua puluh' => [20, 20],
    'tidak ada di daftar' => [100, 10],
    'nol' => [0, 10],
]);

it('memakai sepuluh baris per halaman sebagai bawaan tabel', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Item::factory()->count(25)->create();

    $this->actingAs($admin)->get(route('items.index'))
        ->assertOk()
        ->assertViewHas('items', fn ($items) => $items->perPage() === 10 && $items->count() === 10 && $items->total() === 25)
        ->assertSee('Menampilkan')
        ->assertSee('Baris per halaman')
        ->assertSee('1</span>', false);
});

it('mengikuti per_page dari kueri', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Item::factory()->count(25)->create();

    $this->actingAs($admin)->get(route('items.index', ['per_page' => 20]))
        ->assertOk()
        ->assertViewHas('items', fn ($items) => $items->perPage() === 20 && $items->count() === 20);

    $this->actingAs($admin)->get(route('items.index', ['per_page' => 5, 'page' => 2]))
        ->assertOk()
        ->assertViewHas('items', fn ($items) => $items->perPage() === 5 && $items->currentPage() === 2 && $items->count() === 5);
});

it('menjaga per_page dan filter saat berpindah halaman', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Item::factory()->count(12)->create();

    $html = $this->actingAs($admin)->get(route('items.index', ['per_page' => 5, 'page' => 2]))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('per_page=5&amp;page=3')
        ->toContain('name="per_page"')
        ->toContain('<option value="5" selected>5</option>')
        ->toContain('aria-current="page"');
});

it('menampilkan kontrol pagination demo pada semua tabel daftar', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Item::factory()->count(3)->create();
    Branch::factory()->count(3)->create();
    User::factory()->count(3)->create();

    foreach (['items.index', 'branches.index', 'users.index'] as $rute) {
        $html = $this->actingAs($admin)->get(route($rute))->assertOk()->getContent();

        expect($html)->toContain('Baris per halaman')
            ->toContain('Menampilkan')
            ->toContain('name="per_page"')
            ->toContain('aria-label="Navigasi halaman tabel"');
    }
});

it('memecah tabel arus kas per halaman', function () {
    $keuangan = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
    $akun = CashAccount::query()->create([
        'name' => 'BCA', 'type' => 'bank', 'opening_balance' => 1000000,
        'opening_date' => '2026-01-01', 'is_active' => true,
    ]);

    foreach (range(1, 14) as $hari) {
        CashTransaction::query()->create([
            'date' => sprintf('2026-12-%02d', $hari),
            'type' => 'masuk',
            'cash_account_id' => $akun->id,
            'amount' => 10000,
            'status' => 'final',
            'created_by' => $keuangan->id,
        ]);
    }

    $this->actingAs($keuangan)->get(route('cash.flow', ['from' => '2026-12-01', 'to' => '2026-12-31']))
        ->assertOk()
        ->assertSee('Menampilkan')
        ->assertViewHas('rows', fn ($rows) => $rows->total() === 14 && $rows->count() === 10);

    $this->actingAs($keuangan)->get(route('cash.flow', ['from' => '2026-12-01', 'to' => '2026-12-31', 'per_page' => 5, 'page' => 2]))
        ->assertOk()
        ->assertViewHas('rows', fn ($rows) => $rows->perPage() === 5 && $rows->currentPage() === 2 && $rows->count() === 5);
});
