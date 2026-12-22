<?php

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\User;
use App\Support\CashFlowQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

function flowAccount(array $attributes = []): CashAccount
{
    return CashAccount::query()->create(array_merge([
        'name' => 'BCA',
        'type' => 'bank',
        'opening_balance' => 1000000,
        'opening_date' => '2026-01-01',
        'is_active' => true,
    ], $attributes));
}

function flowTransaction(CashAccount $account, string $type, float $amount, string $date, string $status = 'final'): CashTransaction
{
    $user = User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);

    return CashTransaction::query()->create([
        'date' => $date,
        'type' => $type,
        'cash_account_id' => $account->id,
        'amount' => $amount,
        'status' => $status,
        'created_by' => $user->id,
    ]);
}

function flowKeuangan(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'keuangan', 'is_active' => true]);
}

function flowRequest(array $query = []): Request
{
    return Request::create('/cash/flow', 'GET', $query);
}

/**
 * @return array<int, array<string, mixed>>
 */
function flowRows(array $query = []): array
{
    return CashFlowQuery::build(flowRequest($query))->all();
}

test('arus kas menghasilkan satu baris per tanggal dan akun dengan saldo akumulatif', function () {
    $bca = flowAccount(['name' => 'BCA', 'opening_balance' => 1000000]);
    $cash = flowAccount(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 200000]);

    flowTransaction($bca, 'masuk', 500000, '2026-12-10');
    flowTransaction($bca, 'keluar', 200000, '2026-12-11');
    flowTransaction($cash, 'keluar', 50000, '2026-12-10');
    flowTransaction($bca, 'masuk', 900000, '2026-12-12', 'draft');

    $rows = flowRows(['from' => '2026-12-10', 'to' => '2026-12-12']);

    expect($rows)->toHaveCount(3);

    expect($rows[0]['date'])->toBe('2026-12-10')
        ->and($rows[0]['account']->name)->toBe('BCA')
        ->and($rows[0]['masuk'])->toBe('500000.00')
        ->and($rows[0]['keluar'])->toBe('0.00')
        ->and($rows[0]['saldo'])->toBe('1500000.00');

    expect($rows[1]['date'])->toBe('2026-12-10')
        ->and($rows[1]['account']->name)->toBe('Cash')
        ->and($rows[1]['keluar'])->toBe('50000.00')
        ->and($rows[1]['saldo'])->toBe('150000.00');

    expect($rows[2]['date'])->toBe('2026-12-11')
        ->and($rows[2]['account']->name)->toBe('BCA')
        ->and($rows[2]['keluar'])->toBe('200000.00')
        ->and($rows[2]['saldo'])->toBe('1300000.00');

    foreach ($rows as $row) {
        expect($row['date'])->not->toBe('2026-12-12');
    }
});

test('saldo baris pertama melanjutkan opening dan transaksi sebelum rentang', function () {
    $bca = flowAccount(['name' => 'BCA', 'opening_balance' => 1000000]);

    flowTransaction($bca, 'masuk', 400000, '2026-12-01');
    flowTransaction($bca, 'keluar', 100000, '2026-12-05');
    flowTransaction($bca, 'masuk', 250000, '2026-12-20');

    $rows = flowRows(['from' => '2026-12-20', 'to' => '2026-12-31']);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['date'])->toBe('2026-12-20')
        ->and($rows[0]['masuk'])->toBe('250000.00')
        ->and($rows[0]['saldo'])->toBe('1550000.00');
});

test('filter akun hanya menyisakan akun yang dipilih', function () {
    $bca = flowAccount(['name' => 'BCA']);
    $cash = flowAccount(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);

    flowTransaction($bca, 'masuk', 300000, '2026-12-10');
    flowTransaction($cash, 'masuk', 90000, '2026-12-10');

    $rows = flowRows(['cash_account_id' => $bca->id]);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['account']->name)->toBe('BCA')
        ->and($rows[0]['masuk'])->toBe('300000.00');
});

test('filter tanggal memotong rentang arus kas', function () {
    $bca = flowAccount(['name' => 'BCA']);

    flowTransaction($bca, 'masuk', 100000, '2026-12-01');
    flowTransaction($bca, 'masuk', 200000, '2026-12-15');
    flowTransaction($bca, 'masuk', 300000, '2026-12-30');

    $rows = flowRows(['from' => '2026-12-10', 'to' => '2026-12-20']);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['date'])->toBe('2026-12-15')
        ->and($rows[0]['masuk'])->toBe('200000.00')
        ->and($rows[0]['saldo'])->toBe('1300000.00');
});

test('total arus kas menjumlahkan seluruh baris', function () {
    $bca = flowAccount(['name' => 'BCA', 'opening_balance' => 500000]);

    flowTransaction($bca, 'masuk', 700000, '2026-12-10');
    flowTransaction($bca, 'keluar', 250000, '2026-12-10');

    $rows = CashFlowQuery::build(flowRequest(['from' => '2026-12-01', 'to' => '2026-12-31']));
    $totals = CashFlowQuery::totals($rows);

    expect($totals['masuk'])->toBe('700000.00')
        ->and($totals['keluar'])->toBe('250000.00')
        ->and($totals['saldo_akhir'])->toBe('950000.00');
});

test('export arus kas memuat lima kolom dan jumlah baris yang sama dengan tabel', function () {
    $bca = flowAccount(['name' => 'BCA', 'opening_balance' => 1000000]);
    $cash = flowAccount(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);

    flowTransaction($bca, 'masuk', 500000, '2026-12-10');
    flowTransaction($cash, 'keluar', 50000, '2026-12-11');

    $manager = flowKeuangan();

    $response = $this->actingAs($manager)->get(route('exports.download', [
        'subject' => 'cash_flow',
        'from' => '2026-12-01',
        'to' => '2026-12-31',
    ]));

    $response->assertOk();

    $rows = readXlsxRows($response);
    $header = $rows[0];
    $body = array_slice($rows, 1);

    expect($header)->toHaveCount(5)
        ->and($header[0])->toBe('Tanggal')
        ->and($header[1])->toBe('Akun')
        ->and($header[2])->toBe('Kas Masuk')
        ->and($header[3])->toBe('Kas Keluar')
        ->and($header[4])->toBe('Saldo')
        ->and($body)->toHaveCount(2)
        ->and($body[0][0])->toBe('2026-12-10')
        ->and((float) $body[0][4])->toBe(1500000.0);
});

test('manager purchasing tidak boleh export maupun membuka arus kas', function () {
    $purchasing = User::factory()->create(['role' => 'manager', 'division' => 'purchasing', 'is_active' => true]);

    $this->actingAs($purchasing)
        ->get(route('exports.download', ['subject' => 'cash_flow']))
        ->assertForbidden();

    $this->actingAs($purchasing)
        ->get(route('cash.flow'))
        ->assertForbidden();
});

test('admin dan manager keuangan membuka halaman arus kas', function () {
    flowAccount(['name' => 'BCA']);

    $this->actingAs(flowKeuangan())->get(route('cash.flow'))->assertOk();
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]))
        ->get(route('cash.flow'))
        ->assertOk();
});

test('halaman arus kas menampilkan saldo format indonesia', function () {
    $bca = flowAccount(['name' => 'BCA', 'opening_balance' => 1000000]);

    flowTransaction($bca, 'masuk', 300000, '2026-12-10');

    $this->actingAs(flowKeuangan())
        ->get(route('cash.flow', ['from' => '2026-12-01', 'to' => '2026-12-31']))
        ->assertOk()
        ->assertSee('1.300.000')
        ->assertSee('BCA');
});
