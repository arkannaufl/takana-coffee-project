<?php

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\User;

function activityPageActor(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['role' => $role, 'is_active' => true], $attributes));

    // Factory pengguna menulis baris log lewat trait; bersihkan agar hitungan
    // halaman hanya memuat baris yang dibangun test ini.
    ActivityLog::query()->delete();

    return $user;
}

function activityPageLog(User $user, array $attributes = []): ActivityLog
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

function activityPageStaf(array $menus = ['log_aktivitas']): User
{
    return activityPageActor('staf', ['staff_menus' => $menus]);
}

test('admin melihat baris semua pengguna di daftar log', function () {
    $admin = activityPageActor('admin');
    $staf = activityPageStaf();

    $logAdmin = activityPageLog($admin, ['description' => 'Jejak admin', 'created_at' => '2026-12-20 08:00:00']);
    activityPageLog($staf, ['description' => 'Jejak staf', 'created_at' => '2026-12-21 08:00:00']);

    $this->actingAs($admin)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertSee('Log Aktivitas')
        ->assertSee('Jejak admin')
        ->assertSee('Jejak staf')
        ->assertSee($admin->name)
        ->assertSee($staf->name)
        ->assertSee('Semua pengguna')
        // Detail kini modal di daftar, bukan halaman sendiri.
        ->assertSee('data-modal-open="activity-detail"', false)
        ->assertSee('data-detail=', false)
        ->assertDontSee('/activity/'.$logAdmin->id);
});

test('manager hanya melihat barisnya sendiri dan tanpa filter pengguna', function () {
    $manager = activityPageActor('manager', ['division' => 'keuangan']);
    $staf = activityPageStaf();

    activityPageLog($manager, ['description' => 'Jejak manager']);
    activityPageLog($staf, ['description' => 'Jejak staf lain']);

    $response = $this->actingAs($manager)->get(route('activity.index'))->assertOk();

    expect($response->viewData('logs')->total())->toBe(1)
        ->and($response->viewData('logs')->pluck('description')->all())->toBe(['Jejak manager']);

    $response->assertDontSee('Jejak staf lain')
        ->assertDontSee('Semua pengguna')
        ->assertDontSee('Export XLSX');
});

test('manager memaksa filter pengguna tetap hanya melihat barisnya sendiri', function () {
    $manager = activityPageActor('manager', ['division' => 'purchasing']);
    $admin = activityPageActor('admin');

    activityPageLog($manager, ['description' => 'Jejak manager']);
    activityPageLog($admin, ['description' => 'Jejak admin']);

    $response = $this->actingAs($manager)
        ->get(route('activity.index', ['user_id' => $admin->id]))
        ->assertOk();

    expect($response->viewData('logs')->total())->toBe(1)
        ->and($response->viewData('logs')->pluck('description')->all())->toBe(['Jejak manager']);
});

test('staf dengan checklist membuka daftar dan yang tanpa checklist ditolak', function () {
    $denganChecklist = activityPageStaf();
    $tanpaChecklist = activityPageStaf([]);
    $compro = activityPageActor('admin_compro');

    activityPageLog($denganChecklist, ['description' => 'Jejak staf berchecklist']);

    $this->actingAs($denganChecklist)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertSee('Jejak staf berchecklist');

    $this->actingAs($tanpaChecklist)->get(route('activity.index'))->assertForbidden();
    $this->actingAs($compro)->get(route('activity.index'))->assertForbidden();
});

test('filter tanggal dan model mempersempit daftar admin', function () {
    $admin = activityPageActor('admin');

    activityPageLog($admin, ['description' => 'Log awal', 'subject_type' => Item::class, 'created_at' => '2026-12-01 08:00:00']);
    activityPageLog($admin, ['description' => 'Log tengah', 'subject_type' => User::class, 'created_at' => '2026-12-10 08:00:00']);
    activityPageLog($admin, ['description' => 'Log akhir', 'subject_type' => Item::class, 'created_at' => '2026-12-20 08:00:00']);

    $rentang = $this->actingAs($admin)
        ->get(route('activity.index', ['from' => '2026-12-10', 'to' => '2026-12-20']))
        ->assertOk();

    expect($rentang->viewData('logs')->total())->toBe(2)
        ->and($rentang->viewData('logs')->pluck('description')->all())->toBe(['Log akhir', 'Log tengah']);

    $model = $this->actingAs($admin)
        ->get(route('activity.index', ['subject_type' => Item::class]))
        ->assertOk();

    expect($model->viewData('logs')->total())->toBe(2)
        ->and($model->viewData('logs')->pluck('description')->all())->toBe(['Log akhir', 'Log awal']);
});

test('modal detail memuat diff lama ke baru dan batas role tetap dijaga', function () {
    $admin = activityPageActor('admin');
    $manager = activityPageActor('manager', ['division' => 'operasional']);
    $staf = activityPageStaf();

    activityPageLog($staf, ['description' => 'Harga naik']);
    activityPageLog($manager, ['description' => 'Jejak manager']);

    $this->actingAs($admin)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertSee('Sebelum')
        ->assertSee('Sesudah')
        ->assertSee('Harga Kemasan')
        ->assertSee('120000')
        ->assertSee('180000')
        ->assertSee($staf->name);

    // Manager tidak melihat baris staf pada daftar, jadi detailnya pun tidak ada.
    $this->actingAs($manager)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertSee('Jejak manager')
        ->assertDontSee('Harga naik');

    $this->actingAs($staf)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertDontSee('Jejak manager');
});

test('detail membuat dan menghapus hanya menampilkan satu sisi', function () {
    $admin = activityPageActor('admin');

    $create = activityPageLog($admin, [
        'action' => 'create',
        'subject_id' => 5,
        'description' => 'Item dibuat',
        'old_values' => null,
        'new_values' => ['name' => 'Biji Kopi'],
    ]);

    $delete = activityPageLog($admin, [
        'action' => 'delete',
        'subject_id' => 6,
        'description' => 'Item dihapus',
        'old_values' => ['name' => 'Biji Lama'],
        'new_values' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertSee('Biji Kopi')
        ->assertSee('Biji Lama')
        ->assertSee('—')
        ->assertSee('Dibuat')
        ->assertSee('Dihapus');

    // Sisi kosong tetap tampil sebagai em dash pada muatan modal.
    expect($create->changes()[0])->toMatchArray(['field' => 'Nama', 'before' => '—'])
        ->and($delete->changes()[0])->toMatchArray(['field' => 'Nama', 'after' => '—']);
});

test('daftar kosong menampilkan pesan tanpa aktivitas', function () {
    $admin = activityPageActor('admin');

    $this->actingAs($admin)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertSee('Belum ada aktivitas pada filter ini.');
});
