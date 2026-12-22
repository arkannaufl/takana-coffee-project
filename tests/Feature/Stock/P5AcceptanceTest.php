<?php

use App\Enums\CashTransactionStatus;
use App\Enums\PurchaseStatus;
use App\Enums\StockTransferStatus;
use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\CashSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->seed(CashSeeder::class);
});

/**
 * Alur penuh P5: pemakaian → pengajuan → keputusan → penerimaan → draft kas → transfer.
 */
test('alur stok dan pengadaan berjalan end-to-end', function () {
    $asal = Branch::factory()->create(['name' => 'Rawamangun Paus']);
    $tujuan = Branch::factory()->create(['name' => 'Tebet']);
    $item = Item::factory()->create([
        'name' => 'Susu UHT',
        'unit' => 'liter',
        'package_qty' => 1,
        'package_price' => 100000,
        'min_stock' => 1,
        'is_active' => true,
    ]);

    $stock = app(StockService::class);

    // Stok awal lewat penyesuaian (tidak ada tipe saldo_awal).
    $stock->adjust($asal->id, $item->id, 20, 'tambah', 'Stok awal demo', User::factory()->create(['role' => 'admin']));
    expect($stock->qtyFor($asal->id, $item->id))->toBe('20.000');

    $staf = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $asal->id,
        'staff_menus' => ['pemakaian_stok', 'pengajuan_pembelian'],
        'is_active' => true,
    ]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);

    // 1. Staf mencatat pemakaian — stok turun langsung.
    $this->actingAs($staf)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'note' => 'Pemakaian pagi',
        'items' => [['item_id' => $item->id, 'qty' => 2]],
    ])->assertRedirect();

    expect($stock->qtyFor($asal->id, $item->id))->toBe('18.000');

    // 2. Staf mengajukan pembelian.
    $this->actingAs($staf)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $asal->id,
        'needed_at' => now()->addDays(3)->toDateString(),
        'note' => 'Restok susu',
        'items' => [['item_id' => $item->id, 'qty_requested' => 5]],
    ])->assertRedirect();

    $purchase = PurchaseRequest::query()->sole();
    $purchaseRow = $purchase->items()->sole();

    expect($purchase->code)->toStartWith('PR-')
        ->and($purchase->status)->toBe(PurchaseStatus::Menunggu)
        ->and((float) $purchase->total_requested)->toBe(500000.0);

    // 3. Keputusan sebagian dengan alasan wajib.
    $this->actingAs($purchasing)->post(route('purchases.decide', $purchase), [
        'action' => 'setuju_sebagian',
        'reason' => 'Anggaran bulan ini hanya cukup tiga liter',
        'items' => [['id' => $purchaseRow->id, 'qty_approved' => 3]],
    ])->assertRedirect();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::DisetujuiSebagian)
        ->and((float) $purchase->total_approved)->toBe(300000.0)
        ->and($purchase->decisions()->count())->toBe(1)
        ->and($stock->qtyFor($asal->id, $item->id))->toBe('18.000');

    // 4. Penerimaan dengan bukti — stok naik, satu draft kas.
    $account = CashAccount::query()->firstOrFail();

    $this->actingAs($purchasing)->post(route('purchases.receive', $purchase), [
        'received_at' => now()->toDateString(),
        'cash_account_id' => $account->id,
        'items' => [['id' => $purchaseRow->id, 'qty_received' => 3]],
        'foto_barang' => [UploadedFile::fake()->image('barang.jpg', 800, 600)],
    ])->assertRedirect();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Diterima)
        ->and($stock->qtyFor($asal->id, $item->id))->toBe('21.000')
        ->and($purchase->attachments()->count())->toBe(1);

    $cash = CashTransaction::query()->sole();

    expect((float) $cash->amount)->toBe(300000.0)
        ->and($cash->status)->toBe(CashTransactionStatus::Draft)
        ->and($cash->expenseCategory->code)->toBe('1.2');

    // 5. Transfer antar cabang: approve tidak memindahkan, receive memindahkan.
    $this->actingAs($purchasing)->post(route('transfers.store'), [
        'from_branch_id' => $asal->id,
        'to_branch_id' => $tujuan->id,
        'note' => 'Kirim ke Tebet',
        'items' => [['item_id' => $item->id, 'qty' => 4]],
    ])->assertRedirect();

    $transfer = StockTransfer::query()->sole();

    expect($transfer->status)->toBe(StockTransferStatus::Menunggu)
        ->and((float) $transfer->total_value)->toBe(400000.0);

    $this->actingAs($purchasing)
        ->post(route('transfers.decide', $transfer), ['decision' => 'setuju'])
        ->assertRedirect();

    expect($stock->qtyFor($asal->id, $item->id))->toBe('21.000')
        ->and($stock->qtyFor($tujuan->id, $item->id))->toBe('0.000');

    $this->actingAs($purchasing)
        ->post(route('transfers.receive', $transfer))
        ->assertRedirect();

    expect($stock->qtyFor($asal->id, $item->id))->toBe('17.000')
        ->and($stock->qtyFor($tujuan->id, $item->id))->toBe('4.000')
        ->and($transfer->fresh()->status)->toBe(StockTransferStatus::Diterima);

    // Kas tidak bertambah dari transfer.
    expect(CashTransaction::query()->count())->toBe(1);

    // Ledger tetap satu-satunya sumber kebenaran: total movement = 21 (20 awal - 2 + 3), minus 4 keluar.
    $penerimaan = StockMovement::query()->where('type', 'penyesuaian')->sum('qty');
    expect(round((float) $penerimaan, 3))->toBe(20.0);
});

test('halaman index dan show dapat diakses role berwenang dan ditolak role lain', function () {
    $branch = Branch::factory()->create(['name' => 'Rawamangun Paus']);
    $other = Branch::factory()->create(['name' => 'Tebet']);
    $item = Item::factory()->create([
        'name' => 'Susu UHT',
        'unit' => 'liter',
        'package_qty' => 1,
        'package_price' => 100000,
        'min_stock' => 1,
        'is_active' => true,
    ]);

    app(StockService::class)->adjust($branch->id, $item->id, 10, 'tambah', 'Stok awal demo', User::factory()->create(['role' => 'admin']));

    $staf = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'staff_menus' => ['pemakaian_stok', 'pengajuan_pembelian', 'tukar_shift', 'log_aktivitas', 'penilaian_karyawan'],
        'is_active' => true,
    ]);
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($staf)->post(route('staff.stock-usage.store'), [
        'usage_date' => now()->toDateString(),
        'items' => [['item_id' => $item->id, 'qty' => 1]],
    ])->assertRedirect();

    $this->actingAs($staf)->post(route('staff.purchase-requests.store'), [
        'branch_id' => $branch->id,
        'needed_at' => now()->addDays(2)->toDateString(),
        'items' => [['item_id' => $item->id, 'qty_requested' => 2]],
    ])->assertRedirect();

    $purchase = PurchaseRequest::query()->sole();
    $purchaseRow = $purchase->items()->sole();

    $this->actingAs($purchasing)->post(route('purchases.decide', $purchase), [
        'action' => 'setuju',
        'items' => [['id' => $purchaseRow->id, 'qty_approved' => 2]],
    ])->assertRedirect();

    $this->actingAs($purchasing)->post(route('transfers.store'), [
        'from_branch_id' => $branch->id,
        'to_branch_id' => $other->id,
        'items' => [['item_id' => $item->id, 'qty' => 1]],
    ])->assertRedirect();

    $transfer = StockTransfer::query()->sole();

    foreach ([$admin, $purchasing] as $actor) {
        $this->actingAs($actor)->get(route('stock.index'))->assertOk();
        $this->actingAs($actor)->get(route('stock.movements'))->assertOk();
        $this->actingAs($actor)->get(route('purchases.index'))->assertOk();
        $this->actingAs($actor)->get(route('purchases.show', $purchase))->assertOk();
        $this->actingAs($actor)->get(route('transfers.index'))->assertOk();
        $this->actingAs($actor)->get(route('transfers.show', $transfer))->assertOk();
    }

    $this->actingAs($staf)->get(route('staff.stock-usage.index'))->assertOk();
    $this->actingAs($staf)->get(route('staff.purchase-requests.index'))->assertOk();
    $this->actingAs($staf)->get(route('staff.purchase-requests.show', $purchase))->assertOk();

    // Staf tidak boleh melihat halaman purchasing/admin.
    $this->actingAs($staf)->get(route('stock.index'))->assertForbidden();
    $this->actingAs($staf)->get(route('purchases.index'))->assertForbidden();
    $this->actingAs($staf)->get(route('transfers.index'))->assertForbidden();

    // Staf cabang lain tidak boleh membuka pengajuan milik staf ini.
    $stafLain = User::factory()->create([
        'role' => 'staf',
        'branch_id' => $other->id,
        'staff_menus' => ['pengajuan_pembelian'],
        'is_active' => true,
    ]);

    $this->actingAs($stafLain)->get(route('staff.purchase-requests.show', $purchase))->assertForbidden();
});
