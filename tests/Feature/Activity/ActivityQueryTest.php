<?php

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\User;
use App\Support\ActivityQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Baris log aktivitas buatan tangan: tabel ini ditulis trait, bukan form,
 * jadi fixture membangun barisnya langsung dengan nilai yang eksplisit.
 */
function activityQueryLog(int $userId, array $attributes = []): ActivityLog
{
    return ActivityLog::create(array_merge([
        'user_id' => $userId,
        'action' => 'update',
        'subject_type' => Item::class,
        'subject_id' => 1,
        'description' => 'Item diperbarui',
        'old_values' => ['name' => 'Lama'],
        'new_values' => ['name' => 'Baru'],
        'ip' => '127.0.0.1',
        'created_at' => now(),
    ], $attributes));
}

function activityQueryActor(string $role = 'staf', array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['role' => $role, 'is_active' => true], $attributes));

    // Factory pengguna ikut menulis baris log lewat trait; bersihkan agar
    // hitungan tiap test hanya memuat baris yang dibangun test ini.
    ActivityLog::query()->delete();

    return $user;
}

function activityQueryRequest(User $user, array $query = []): Request
{
    $request = Request::create('/activity', 'GET', $query);
    $request->setUserResolver(fn () => $user);

    return $request;
}

test('activity_logs memiliki indeks filter pengguna dan waktu', function () {
    $indexes = collect(Schema::getIndexes('activity_logs'))
        ->map(fn (array $index) => implode(',', $index['columns']));

    expect($indexes)->toContain('user_id,created_at')
        ->and($indexes)->toContain('created_at');
});

test('label model memakai nama Indonesia dengan fallback headline', function () {
    $log = new ActivityLog(['subject_type' => Item::class]);
    $unknown = new ActivityLog(['subject_type' => 'App\\Models\\TidakAda']);
    $empty = new ActivityLog(['subject_type' => null]);

    expect($log->subjectLabel())->toBe('Barang')
        ->and($unknown->subjectLabel())->toBe(Str::headline('TidakAda'))
        ->and($empty->subjectLabel())->toBe('-');
});

test('label aksi memetakan aksi yang ditulis trait dan fallback ucfirst', function () {
    expect((new ActivityLog(['action' => 'create']))->actionLabel())->toBe('Dibuat')
        ->and((new ActivityLog(['action' => 'update']))->actionLabel())->toBe('Diperbarui')
        ->and((new ActivityLog(['action' => 'delete']))->actionLabel())->toBe('Dihapus')
        ->and((new ActivityLog(['action' => 'receive']))->actionLabel())->toBe('Diterima')
        ->and((new ActivityLog(['action' => 'koreksi']))->actionLabel())->toBe('Koreksi');
});

test('changes menyusun diff lama ke baru per kolom', function () {
    $log = new ActivityLog([
        'old_values' => ['package_price' => 120000, 'is_active' => true],
        'new_values' => ['package_price' => 180000, 'is_active' => false],
    ]);

    $changes = $log->changes();

    expect($changes)->toHaveCount(2)
        ->and($changes[0])->toMatchArray(['field' => 'Aktif', 'before' => 'Ya', 'after' => 'Tidak'])
        ->and($changes[1])->toMatchArray(['field' => 'Harga Kemasan', 'before' => '120000', 'after' => '180000'])
        ->and($log->changesSummary())->toBe('Aktif: Ya -> Tidak; Harga Kemasan: 120000 -> 180000');
});

test('changes memperlakukan sisi kosong sebagai strip', function () {
    $create = new ActivityLog(['old_values' => null, 'new_values' => ['name' => 'Baru']]);
    $delete = new ActivityLog(['old_values' => ['name' => 'Lama'], 'new_values' => null]);
    $kosong = new ActivityLog(['old_values' => null, 'new_values' => null]);

    expect($create->changes()[0])->toMatchArray(['field' => 'Nama', 'before' => '—', 'after' => 'Baru'])
        ->and($delete->changes()[0])->toMatchArray(['field' => 'Nama', 'before' => 'Lama', 'after' => '—'])
        ->and($kosong->changes())->toBe([])
        ->and($kosong->changesSummary())->toBe('');
});

test('label kolom memakai nama Indonesia dengan fallback spasi', function () {
    $log = new ActivityLog;

    expect($log->fieldLabel('package_price'))->toBe('Harga Kemasan')
        ->and($log->fieldLabel('division'))->toBe('Divisi')
        ->and($log->fieldLabel('kolom_baru'))->toBe('kolom baru');
});

test('build membatasi baris ke milik sendiri untuk role selain admin', function () {
    $admin = activityQueryActor('admin');
    $manager = activityQueryActor('manager', ['division' => 'keuangan']);
    $staf = activityQueryActor('staf');

    activityQueryLog($admin->id, ['description' => 'admin satu', 'created_at' => '2026-12-01 08:00:00']);
    activityQueryLog($staf->id, ['description' => 'staf satu', 'created_at' => '2026-12-02 08:00:00']);
    activityQueryLog($staf->id, ['description' => 'staf dua', 'created_at' => '2026-12-03 08:00:00']);

    expect(ActivityQuery::build(activityQueryRequest($admin))->count())->toBe(3)
        ->and(ActivityQuery::build(activityQueryRequest($manager))->count())->toBe(0)
        ->and(ActivityQuery::build(activityQueryRequest($staf))->pluck('description')->all())->toBe(['staf dua', 'staf satu']);
});

test('filter pengguna hanya berlaku untuk admin', function () {
    $admin = activityQueryActor('admin');
    $staf = activityQueryActor('staf');

    activityQueryLog($admin->id, ['description' => 'punya admin', 'created_at' => '2026-12-01 08:00:00']);
    activityQueryLog($staf->id, ['description' => 'punya staf', 'created_at' => '2026-12-02 08:00:00']);

    $adminRows = ActivityQuery::build(activityQueryRequest($admin, ['user_id' => $staf->id]));
    $stafRows = ActivityQuery::build(activityQueryRequest($staf, ['user_id' => $admin->id]));

    expect($adminRows->pluck('description')->all())->toBe(['punya staf'])
        ->and($stafRows->pluck('description')->all())->toBe(['punya staf']);
});

test('filter tanggal menyaring per hari dan filter model menyaring per kelas', function () {
    $admin = activityQueryActor('admin');

    activityQueryLog($admin->id, ['description' => 'awal', 'subject_type' => Item::class, 'created_at' => '2026-12-01 23:59:00']);
    activityQueryLog($admin->id, ['description' => 'tengah', 'subject_type' => User::class, 'created_at' => '2026-12-05 10:00:00']);
    activityQueryLog($admin->id, ['description' => 'akhir', 'subject_type' => Item::class, 'created_at' => '2026-12-10 00:00:00']);

    $rentang = ActivityQuery::build(activityQueryRequest($admin, ['from' => '2026-12-05', 'to' => '2026-12-10']));
    $model = ActivityQuery::build(activityQueryRequest($admin, ['subject_type' => Item::class]));
    $liar = ActivityQuery::build(activityQueryRequest($admin, ['subject_type' => 'App\\Models\\TidakAda']));

    expect($rentang->pluck('description')->sort()->values()->all())->toBe(['akhir', 'tengah'])
        ->and($model->pluck('description')->sort()->values()->all())->toBe(['akhir', 'awal'])
        ->and($liar->count())->toBe(3);
});

test('build mengurutkan terbaru dulu lalu id terbesar', function () {
    $admin = activityQueryActor('admin');

    $lama = activityQueryLog($admin->id, ['description' => 'lama', 'created_at' => '2026-12-01 08:00:00']);
    $baru = activityQueryLog($admin->id, ['description' => 'baru', 'created_at' => '2026-12-02 08:00:00']);

    expect(ActivityQuery::build(activityQueryRequest($admin))->pluck('description')->all())->toBe(['baru', 'lama'])
        ->and($baru->created_at->greaterThan($lama->created_at))->toBeTrue();
});

test('columns menghasilkan sembilan kolom export berlabel Indonesia', function () {
    $admin = activityQueryActor('admin');
    $log = activityQueryLog($admin->id, [
        'action' => 'update',
        'subject_type' => Item::class,
        'subject_id' => 7,
        'description' => 'Item diperbarui',
        'old_values' => ['package_price' => 120000],
        'new_values' => ['package_price' => 180000],
        'ip' => '10.0.0.7',
        'created_at' => '2026-12-02 09:30:00',
    ]);
    $log->load('user');

    $columns = ActivityQuery::columns();
    $cells = collect($columns)->map(fn (callable $column) => $column($log))->all();

    expect(array_keys($columns))->toBe(['Waktu', 'Pengguna', 'Peran', 'Aksi', 'Model', 'ID Model', 'Deskripsi', 'IP', 'Perubahan'])
        ->and(array_values($cells))->toBe([
            '2026-12-02 09:30:00',
            $admin->name,
            'Administrator',
            'Diperbarui',
            'Barang',
            7,
            'Item diperbarui',
            '10.0.0.7',
            'Harga Kemasan: 120000 -> 180000',
        ]);
});

test('filters hanya memuat pengguna untuk admin dan users mengurutkan nama', function () {
    $admin = activityQueryActor('admin');
    $manager = activityQueryActor('manager');

    $adminFilters = ActivityQuery::filters(activityQueryRequest($admin, [
        'from' => '2026-12-01',
        'to' => '2026-12-31',
        'user_id' => $manager->id,
        'subject_type' => Item::class,
    ]), $admin);

    $managerFilters = ActivityQuery::filters(activityQueryRequest($manager, [
        'from' => '2026-12-01',
        'user_id' => $admin->id,
        'subject_type' => 'App\\Models\\TidakAda',
    ]), $manager);

    expect($adminFilters)->toBe([
        'from' => '2026-12-01',
        'to' => '2026-12-31',
        'user_id' => (string) $manager->id,
        'subject_type' => Item::class,
    ])->and($managerFilters)->toBe(['from' => '2026-12-01'])
        ->and(ActivityQuery::users())->toHaveKey($manager->id)
        ->and(array_values(ActivityQuery::users()))
        ->toBe(collect([$admin, $manager])->sortBy('name')->pluck('name')->values()->all());
});
