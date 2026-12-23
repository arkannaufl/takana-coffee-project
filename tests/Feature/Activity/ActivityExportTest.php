<?php

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\User;
use Illuminate\Testing\TestResponse;

function activityExpActor(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['role' => $role, 'is_active' => true], $attributes));

    // Factory pengguna menulis baris log lewat trait; bersihkan agar isi file
    // hanya memuat baris yang dibangun test ini.
    ActivityLog::query()->delete();

    return $user;
}

function activityExpLog(User $user, array $attributes = []): ActivityLog
{
    return ActivityLog::create(array_merge([
        'user_id' => $user->id,
        'action' => 'update',
        'subject_type' => Item::class,
        'subject_id' => 1,
        'description' => 'Item diperbarui',
        'old_values' => ['package_price' => 120000],
        'new_values' => ['package_price' => 180000],
        'ip' => '127.0.0.1',
        'created_at' => '2026-12-20 09:00:00',
    ], $attributes));
}

function activityExpDownload(array $query = []): TestResponse
{
    return test()->get(route('exports.download', array_merge(['subject' => 'activity'], $query)));
}

test('export log aktivitas memuat header dan seluruh baris', function () {
    $admin = activityExpActor('admin');
    $staf = activityExpActor('staf', ['staff_menus' => ['log_aktivitas']]);

    activityExpLog($admin, [
        'description' => 'Item baru',
        'action' => 'create',
        'subject_id' => 4,
        'old_values' => null,
        'new_values' => ['name' => 'Biji Kopi'],
        'ip' => '10.0.0.1',
        'created_at' => '2026-12-19 08:00:00',
    ]);
    activityExpLog($staf, [
        'description' => 'Harga naik',
        'subject_id' => 7,
        'ip' => '10.0.0.7',
        'created_at' => '2026-12-20 09:00:00',
    ]);

    $response = $this->actingAs($admin)->get(route('exports.download', ['subject' => 'activity']));
    $response->assertOk();

    $rows = readXlsxRows($response);

    expect($rows[0])->toBe(['Waktu', 'Pengguna', 'Peran', 'Aksi', 'Model', 'ID Model', 'Deskripsi', 'IP', 'Perubahan'])
        ->and($rows)->toHaveCount(3)
        ->and($rows[1][0])->toBe('2026-12-20 09:00:00')
        ->and($rows[1][1])->toBe($staf->name)
        ->and($rows[1][2])->toBe('Staf')
        ->and($rows[1][3])->toBe('Diperbarui')
        ->and($rows[1][4])->toBe('Barang')
        ->and((string) $rows[1][5])->toBe('7')
        ->and($rows[1][6])->toBe('Harga naik')
        ->and($rows[1][7])->toBe('10.0.0.7')
        ->and($rows[1][8])->toBe('Harga Kemasan: 120000 -> 180000')
        ->and($rows[2][1])->toBe($admin->name)
        ->and($rows[2][3])->toBe('Dibuat')
        ->and($rows[2][8])->toBe('Nama: — -> Biji Kopi');
});

test('filter layar ikut mempersempit isi file export', function () {
    $admin = activityExpActor('admin');

    activityExpLog($admin, ['description' => 'Log item', 'subject_type' => Item::class, 'created_at' => '2026-12-01 08:00:00']);
    activityExpLog($admin, ['description' => 'Log pengguna', 'subject_type' => User::class, 'created_at' => '2026-12-10 08:00:00']);

    $rows = readXlsxRows($this->actingAs($admin)->get(route('exports.download', [
        'subject' => 'activity',
        'subject_type' => Item::class,
    ])));

    expect($rows)->toHaveCount(2)
        ->and($rows[1][4])->toBe('Barang')
        ->and($rows[1][6])->toBe('Log item');

    $rows = readXlsxRows($this->actingAs($admin)->get(route('exports.download', [
        'subject' => 'activity',
        'from' => '2026-12-05',
        'to' => '2026-12-31',
    ])));

    expect($rows)->toHaveCount(2)
        ->and($rows[1][6])->toBe('Log pengguna');
});

test('export log aktivitas ditolak untuk selain admin', function () {
    $manager = activityExpActor('manager', ['division' => 'operasional']);
    $staf = activityExpActor('staf', ['staff_menus' => ['log_aktivitas']]);
    $compro = activityExpActor('admin_compro');

    activityExpLog($manager);

    $this->actingAs($manager)->get(route('exports.download', ['subject' => 'activity']))->assertForbidden();
    $this->actingAs($staf)->get(route('exports.download', ['subject' => 'activity']))->assertForbidden();
    $this->actingAs($compro)->get(route('exports.download', ['subject' => 'activity']))->assertForbidden();
});

test('tombol export hanya dirender untuk admin', function () {
    $admin = activityExpActor('admin');
    $manager = activityExpActor('manager', ['division' => 'keuangan']);

    activityExpLog($admin);

    $this->actingAs($admin)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertSee('Export XLSX')
        ->assertSee(route('exports.download', ['subject' => 'activity']), false);

    $this->actingAs($manager)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertDontSee('Export XLSX');
});
