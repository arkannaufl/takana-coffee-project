<?php

use App\Enums\StockMovementType;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Item;
use App\Models\StockUsage;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Support\Carbon;

function p10AccAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function p10AccManager(string $division = 'keuangan'): User
{
    return User::factory()->create(['role' => 'manager', 'division' => $division, 'is_active' => true]);
}

function p10AccStaf(Branch $branch, array $menus): User
{
    return User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => $menus,
        'is_active' => true,
    ]);
}

beforeEach(function () {
    Carbon::setTestNow('2026-12-23 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('alur log aktivitas terbukti utuh dari tulis jejak sampai export', function () {
    $admin = p10AccAdmin();
    $manager = p10AccManager();
    $branch = Branch::factory()->create();
    $stafA = p10AccStaf($branch, ['log_aktivitas', 'pemakaian_stok']);
    $stafB = p10AccStaf($branch, []);
    $compro = User::factory()->create(['role' => 'admin_compro', 'is_active' => true]);
    $item = Item::factory()->create(['name' => 'Susu UHT', 'unit_price' => 15000, 'package_price' => 20000, 'is_active' => true]);

    ActivityLog::query()->delete();

    // (a) admin membuat cabang lewat route asli → log create.
    $this->actingAs($admin)
        ->post(route('branches.store'), [
            'name' => 'Cabang Uji P10',
            'address' => 'Jl. Uji 1',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'radius_m' => 150,
            'is_active' => '1',
        ])
        ->assertRedirect();

    $cabangBaru = Branch::query()->where('name', 'Cabang Uji P10')->sole();

    expect(ActivityLog::query()->where('subject_type', Branch::class)->where('subject_id', $cabangBaru->id)->where('action', 'create')->exists())->toBeTrue();

    // (b) admin mengubah harga barang → log update dengan diff.
    $item->update(['package_price' => 180000]);

    $logHarga = ActivityLog::query()
        ->where('subject_type', Item::class)
        ->where('subject_id', $item->id)
        ->where('action', 'update')
        ->sole();

    expect((float) $logHarga->old_values['package_price'])->toBe(20000.0)
        ->and((float) $logHarga->new_values['package_price'])->toBe(180000.0);

    // (c) staf A mencatat pemakaian stok lewat route asli → log StockUsage.
    app(StockService::class)->record($branch->id, $item->id, StockMovementType::Penerimaan, 10, 15000, $item, $admin, 'stok awal');

    $this->actingAs($stafA)->post(route('staff.stock-usage.store'), [
        'usage_date' => '2026-12-23',
        'note' => 'Pemakaian shift pagi',
        'items' => [['item_id' => $item->id, 'qty' => 2]],
    ])->assertRedirect();

    $usage = StockUsage::query()->sole();
    expect(ActivityLog::query()->where('subject_type', StockUsage::class)->where('subject_id', $usage->id)->where('action', 'create')->exists())->toBeTrue();

    // (d) admin melihat jejak semua pengguna.
    $daftarAdmin = $this->actingAs($admin)->get(route('activity.index'))->assertOk();
    $totalSemua = ActivityLog::count();

    expect($daftarAdmin->viewData('logs')->total())->toBe($totalSemua)
        ->and($daftarAdmin->viewData('logs')->pluck('user_id')->unique()->filter()->count())->toBeGreaterThan(1);

    // (e) manager keuangan hanya melihat barisnya sendiri (nihil) dan tanpa filter pengguna.
    $daftarManager = $this->actingAs($manager)->get(route('activity.index'))->assertOk();

    expect($daftarManager->viewData('logs')->total())->toBe(0);
    $daftarManager->assertDontSee('Semua pengguna');

    // (f) staf A hanya barisnya sendiri; staf B tanpa checklist & compro ditolak.
    $daftarStaf = $this->actingAs($stafA)->get(route('activity.index'))->assertOk();

    expect($daftarStaf->viewData('logs')->total())->toBe(ActivityLog::query()->where('user_id', $stafA->id)->count())
        ->and($daftarStaf->viewData('logs')->pluck('user_id')->unique()->all())->toBe([$stafA->id]);

    $this->actingAs($stafB)->get(route('activity.index'))->assertForbidden();
    $this->actingAs($compro)->get(route('activity.index'))->assertForbidden();

    // (g) admin membuka detail log harga lewat modal di daftar → kolom Harga Kemasan
    // dengan nilai lama & baru.
    $this->actingAs($admin)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertSee('Harga Kemasan')
        ->assertSee('20000')
        ->assertSee('180000');

    // (h) filter tanggal + model + pengguna mempersempit daftar.
    $terfilter = $this->actingAs($admin)->get(route('activity.index', [
        // created_at diisi DB (bukan Carbon::setTestNow), jadi rentang filter
        // memakai tanggal log itu sendiri agar tidak bergantung jam mesin.
        'from' => $logHarga->created_at->toDateString(),
        'to' => $logHarga->created_at->toDateString(),
        'subject_type' => Item::class,
        'user_id' => $admin->id,
    ]))->assertOk();

    expect($terfilter->viewData('logs')->pluck('subject_type')->unique()->all())->toBe([Item::class])
        ->and($terfilter->viewData('logs')->pluck('user_id')->unique()->all())->toBe([$admin->id])
        ->and($terfilter->viewData('logs')->total())->toBeLessThan($totalSemua);

    // (i) export mengikuti filter; manager ditolak.
    $rows = readXlsxRows($this->actingAs($admin)->get(route('exports.download', [
        'subject' => 'activity',
        'subject_type' => Item::class,
    ])));

    expect($rows[0][4])->toBe('Model')
        ->and(collect(array_slice($rows, 1))->pluck(4)->unique()->all())->toBe(['Barang']);

    $this->actingAs($manager)->get(route('exports.download', ['subject' => 'activity']))->assertForbidden();

    // (j) hapus barang → log delete menyimpan snapshot di sisi "Sebelum" dan modal detailnya terisi.
    $barangHapus = Item::factory()->create(['name' => 'Barang Hapus', 'package_price' => 5000, 'is_active' => true]);
    $barangHapus->delete();

    $logHapus = ActivityLog::query()
        ->where('subject_type', Item::class)
        ->where('subject_id', $barangHapus->id)
        ->where('action', 'delete')
        ->sole();

    expect($logHapus->new_values)->toBeNull()
        ->and($logHapus->old_values['name'])->toBe('Barang Hapus');

    $this->actingAs($admin)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertSee('Barang Hapus')
        ->assertSee('Dihapus')
        ->assertSee('—');
});
