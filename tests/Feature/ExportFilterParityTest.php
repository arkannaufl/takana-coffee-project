<?php

use App\Enums\StaffMenu;
use App\Models\Branch;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Paritas filter export
|--------------------------------------------------------------------------
| File Excel harus berisi baris yang sama dengan tabel di layar: setiap
| filter yang dikirim halaman ikut dipakai saat menyusun data export.
*/

it('export pengguna mengikuti filter peran, cabang, dan kata kunci', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $cabangA = Branch::factory()->create(['name' => 'Cabang Alpha']);
    $cabangB = Branch::factory()->create(['name' => 'Cabang Beta']);
    User::factory()->create(['role' => 'staf', 'name' => 'Sari Staf', 'email' => 'sari@takana.test', 'branch_id' => $cabangA->id]);
    User::factory()->create(['role' => 'staf', 'name' => 'Budi Staf', 'email' => 'budi@takana.test', 'branch_id' => $cabangB->id]);
    User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'name' => 'Mira Manager']);

    $semua = readXlsxRows($this->actingAs($admin)->get(route('exports.download', 'users')));
    $perPeran = readXlsxRows($this->actingAs($admin)->get(route('exports.download', ['users', 'role' => 'staf'])));
    $perCabang = readXlsxRows($this->actingAs($admin)->get(route('exports.download', ['users', 'branch_id' => $cabangA->id])));
    $perCari = readXlsxRows($this->actingAs($admin)->get(route('exports.download', ['users', 'q' => 'budi'])));

    expect($semua)->toHaveCount(5)
        ->and($perPeran)->toHaveCount(3)
        ->and($perCabang)->toHaveCount(2)
        ->and($perCabang[1][1])->toBe('sari@takana.test')
        ->and($perCari)->toHaveCount(2)
        ->and($perCari[1][1])->toBe('budi@takana.test');
});

it('export barang mengikuti kata kunci pencarian', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Item::factory()->create(['name' => 'Susu UHT', 'unit' => 'liter']);
    Item::factory()->create(['name' => 'Cup 12oz', 'unit' => 'pcs']);

    $semua = readXlsxRows($this->actingAs($admin)->get(route('exports.download', 'items')));
    $cari = readXlsxRows($this->actingAs($admin)->get(route('exports.download', ['items', 'q' => 'cup'])));

    expect($semua)->toHaveCount(3)
        ->and($cari)->toHaveCount(2)
        ->and($cari[1][0])->toBe('Cup 12oz');
});

it('export cabang mengikuti kata kunci pencarian', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Branch::factory()->create(['name' => 'Cabang Alpha', 'address' => 'Jalan Merdeka 1']);
    Branch::factory()->create(['name' => 'Cabang Beta', 'address' => 'Jalan Sudirman 2']);

    $cari = readXlsxRows($this->actingAs($admin)->get(route('exports.download', ['branches', 'q' => 'sudirman'])));

    expect($cari)->toHaveCount(2)
        ->and($cari[1][0])->toBe('Cabang Beta');
});

it('export shift mengikuti kata kunci pencarian', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    foreach ([['Shift Pagi', '07:00', '16:00'], ['Shift Malam', '20:00', '00:00']] as [$nama, $mulai, $selesai]) {
        Shift::create([
            'name' => $nama,
            'start_time' => $mulai,
            'end_time' => $selesai,
            'crosses_midnight' => $selesai === '00:00',
        ]);
    }

    $cari = readXlsxRows($this->actingAs($admin)->get(route('exports.download', ['shifts', 'q' => 'malam'])));

    expect($cari)->toHaveCount(2)
        ->and($cari[1][0])->toBe('Shift Malam');
});

it('export jadwal staf mengikuti filter tanggal, cabang, dan kata kunci', function () {
    $cabang = Branch::factory()->create(['name' => 'Cabang Alpha']);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $cabang->id]);
    $staf = User::factory()->create(['role' => 'staf', 'name' => 'Sari Staf', 'branch_id' => $cabang->id]);
    $pagi = Shift::create(['name' => 'Shift Pagi', 'start_time' => '07:00', 'end_time' => '16:00', 'crosses_midnight' => false]);
    $malam = Shift::create(['name' => 'Shift Malam', 'start_time' => '20:00', 'end_time' => '00:00', 'crosses_midnight' => true]);

    ShiftSchedule::create([
        'user_id' => $staf->id,
        'shift_id' => $pagi->id,
        'branch_id' => $cabang->id,
        'work_date' => '2026-01-05',
        'created_by' => $manager->id,
    ]);
    ShiftSchedule::create([
        'user_id' => $staf->id,
        'shift_id' => $malam->id,
        'branch_id' => $cabang->id,
        'work_date' => '2026-01-06',
        'created_by' => $manager->id,
    ]);

    $semua = readXlsxRows($this->actingAs($manager)->get(route('exports.download', 'schedules')));
    $perTanggal = readXlsxRows($this->actingAs($manager)->get(route('exports.download', ['schedules', 'work_date' => '2026-01-06'])));
    $perCari = readXlsxRows($this->actingAs($manager)->get(route('exports.download', ['schedules', 'q' => 'malam'])));

    expect($semua)->toHaveCount(3)
        ->and($perTanggal)->toHaveCount(2)
        ->and($perTanggal[1][0])->toBe('2026-01-06')
        ->and($perCari)->toHaveCount(2)
        ->and($perCari[1][3])->toBe('Shift Malam');
});

it('export pengajuan pembelian mengikuti kata kunci pencarian', function () {
    $cabang = Branch::factory()->create(['name' => 'Cabang Alpha']);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'branch_id' => $cabang->id]);
    $staf = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $cabang->id,
        'staff_menus' => [StaffMenu::PengajuanPembelian->value],
    ]);
    $stafLain = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $cabang->id,
        'staff_menus' => [StaffMenu::PengajuanPembelian->value],
    ]);

    foreach ([['PR-FILTER-001', $staf, 'menunggu'], ['PR-FILTER-002', $stafLain, 'disetujui']] as [$kode, $pemohon, $status]) {
        PurchaseRequest::create([
            'code' => $kode,
            'branch_id' => $cabang->id,
            'requested_by' => $pemohon->id,
            'status' => $status,
            'total_requested' => 100000,
            'total_approved' => 0,
            'needed_at' => today()->addWeek(),
            'submitted_at' => now(),
        ]);
    }

    $semua = readXlsxRows($this->actingAs($purchasing)->get(route('exports.download', 'purchase_requests')));
    $perCari = readXlsxRows($this->actingAs($purchasing)->get(route('exports.download', ['purchase_requests', 'q' => '002'])));

    expect($semua)->toHaveCount(3)
        ->and($perCari)->toHaveCount(2)
        ->and($perCari[1][0])->toBe('PR-FILTER-002');
});

it('export transfer stok mengikuti kata kunci pencarian', function () {
    $asal = Branch::factory()->create(['name' => 'Cabang Asal']);
    $tujuan = Branch::factory()->create(['name' => 'Cabang Tujuan']);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'branch_id' => $asal->id]);

    foreach (['TR-FILTER-001' => 'Kirim pagi', 'TR-FILTER-002' => 'Kirim sore'] as $kode => $catatan) {
        StockTransfer::create([
            'code' => $kode,
            'from_branch_id' => $asal->id,
            'to_branch_id' => $tujuan->id,
            'requested_by' => $purchasing->id,
            'status' => 'menunggu',
            'total_value' => 50000,
            'note' => $catatan,
        ]);
    }

    $semua = readXlsxRows($this->actingAs($purchasing)->get(route('exports.download', 'stock_transfers')));
    $perCari = readXlsxRows($this->actingAs($purchasing)->get(route('exports.download', ['stock_transfers', 'q' => 'sore'])));

    expect($semua)->toHaveCount(3)
        ->and($perCari)->toHaveCount(2)
        ->and($perCari[1][0])->toBe('TR-FILTER-002');
});

it('tautan export di layar membawa filter yang sedang aktif', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['role' => 'staf', 'name' => 'Sari Staf', 'email' => 'sari@takana.test']);
    Item::factory()->create(['name' => 'Susu UHT', 'unit' => 'liter']);

    $users = $this->actingAs($admin)->get(route('users.index', ['q' => 'sari']))->assertOk()->getContent();
    $items = $this->actingAs($admin)->get(route('items.index', ['q' => 'susu']))->assertOk()->getContent();

    expect($users)->toContain('/exports/users?')
        ->and($users)->toContain('q=sari')
        ->and($items)->toContain('/exports/items?')
        ->and($items)->toContain('q=susu');
});
