<?php

use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Item;
use App\Models\User;
use App\Support\PerPage;
use Illuminate\Support\Facades\File;

it('membatasi ukuran halaman ke pilihan yang tersedia', function (int $masukan, int $harapan) {
    $this->get('/login?per_page='.$masukan);

    expect(PerPage::resolve())->toBe($harapan);
})->with([
    'default' => [10, 10],
    'lima belas' => [15, 15],
    'lima puluh' => [50, 50],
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

    $this->actingAs($admin)->get(route('items.index', ['per_page' => 25]))
        ->assertOk()
        ->assertViewHas('items', fn ($items) => $items->perPage() === 25 && $items->count() === 25);

    $this->actingAs($admin)->get(route('items.index', ['per_page' => 15, 'page' => 2]))
        ->assertOk()
        ->assertViewHas('items', fn ($items) => $items->perPage() === 15 && $items->currentPage() === 2 && $items->count() === 10);
});

it('menjaga per_page dan filter saat berpindah halaman', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Item::factory()->count(25)->create();

    $html = $this->actingAs($admin)->get(route('items.index', ['per_page' => 15, 'page' => 2]))
        ->assertOk()
        ->getContent();

    // Halaman 2 adalah halaman terakhir, jadi nomor 2 tampil sebagai teks aktif
    // dan tautan yang membawa `per_page` adalah tombol "sebelumnya".
    expect($html)->toContain('per_page=15&amp;page=1')
        ->toContain('16')
        ->toContain('dari')
        ->toContain('name="per_page"')
        ->toContain('<option value="15" selected>15</option>')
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

    $this->actingAs($keuangan)->get(route('cash.flow', ['from' => '2026-12-01', 'to' => '2026-12-31', 'per_page' => 10, 'page' => 2]))
        ->assertOk()
        ->assertViewHas('rows', fn ($rows) => $rows->perPage() === 10 && $rows->currentPage() === 2 && $rows->count() === 4 && $rows->total() === 14);
});

it('memasang pagination pada semua tabel termasuk halaman detail dan laporan', function () {
    $view = fn (string $nama) => file_get_contents(resource_path('views/'.$nama.'.blade.php'));

    // Setiap view bertabel harus punya footer pagination; jumlah footer minimal
    // sama dengan jumlah tabelnya.
    $bertabel = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($file) => str_ends_with($file->getFilename(), '.blade.php'))
        ->mapWithKeys(fn ($file) => [str_replace('\\', '/', $file->getRelativePathname()) => $file->getContents()]);

    // Tabel penerimaan barang adalah grid input (items[i][qty_received]); kalau
    // dipecah per halaman, baris di halaman lain tidak ikut terkirim.
    $tanpa = $bertabel
        ->except(['purchases/_receive-fields.blade.php'])
        ->filter(fn ($isi) => preg_match('/<x-ui\.table[\s>]/', $isi) === 1)
        // <x-ui.table-toolbar> bukan tabel; hitung hanya tag tabel yang sebenarnya.
        ->reject(fn ($isi) => substr_count($isi, '<x-ui.pagination') >= preg_match_all('/<x-ui\.table[\s>]/', $isi))
        ->keys();

    expect($tanpa->all())->toBe([]);
});
