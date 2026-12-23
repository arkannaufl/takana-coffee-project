<?php

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

function activityPolicyLog(User $user): ActivityLog
{
    return ActivityLog::create([
        'user_id' => $user->id,
        'action' => 'update',
        'subject_type' => 'App\\Models\\Item',
        'subject_id' => 1,
        'description' => 'Item diperbarui',
        'old_values' => ['name' => 'Lama'],
        'new_values' => ['name' => 'Baru'],
        'ip' => '127.0.0.1',
        'created_at' => now(),
    ]);
}

function activityPolicyUser(string $role, array $attributes = []): User
{
    return User::factory()->create(array_merge(['role' => $role, 'is_active' => true], $attributes));
}

test('viewAny membuka halaman untuk admin dan seluruh manager', function () {
    $admin = activityPolicyUser('admin');
    $operasional = activityPolicyUser('manager', ['division' => 'operasional']);
    $keuangan = activityPolicyUser('manager', ['division' => 'keuangan']);
    $purchasing = activityPolicyUser('manager', ['division' => 'purchasing']);

    expect(Gate::forUser($admin)->allows('activity.viewAny'))->toBeTrue()
        ->and(Gate::forUser($operasional)->allows('activity.viewAny'))->toBeTrue()
        ->and(Gate::forUser($keuangan)->allows('activity.viewAny'))->toBeTrue()
        ->and(Gate::forUser($purchasing)->allows('activity.viewAny'))->toBeTrue();
});

test('viewAny membuka halaman untuk staf tanpa melihat checklist di level policy', function () {
    $denganChecklist = activityPolicyUser('staf', ['staff_menus' => ['log_aktivitas']]);
    $tanpaChecklist = activityPolicyUser('staf', ['staff_menus' => []]);

    // Checklist ditegakkan middleware `staff-menu:log_aktivitas` (Ruling 1),
    // jadi policy cukup memutuskan peran.
    expect(Gate::forUser($denganChecklist)->allows('activity.viewAny'))->toBeTrue()
        ->and(Gate::forUser($tanpaChecklist)->allows('activity.viewAny'))->toBeTrue();
});

test('admin compro tidak diberi akses log aktivitas', function () {
    $compro = activityPolicyUser('admin_compro');

    expect(Gate::forUser($compro)->allows('activity.viewAny'))->toBeFalse()
        ->and(Gate::forUser($compro)->allows('activity.export'))->toBeFalse();
});

test('view hanya membuka baris sendiri untuk role selain admin', function () {
    $admin = activityPolicyUser('admin');
    $manager = activityPolicyUser('manager', ['division' => 'keuangan']);
    $staf = activityPolicyUser('staf', ['staff_menus' => ['log_aktivitas']]);
    $compro = activityPolicyUser('admin_compro');

    $logAdmin = activityPolicyLog($admin);
    $logStaf = activityPolicyLog($staf);

    expect(Gate::forUser($admin)->allows('activity.view', $logStaf))->toBeTrue()
        ->and(Gate::forUser($manager)->allows('activity.view', $logAdmin))->toBeFalse()
        ->and(Gate::forUser($staf)->allows('activity.view', $logStaf))->toBeTrue()
        ->and(Gate::forUser($staf)->allows('activity.view', $logAdmin))->toBeFalse()
        ->and(Gate::forUser($compro)->allows('activity.view', $logAdmin))->toBeFalse();
});

test('export hanya untuk admin', function () {
    $admin = activityPolicyUser('admin');
    $manager = activityPolicyUser('manager', ['division' => 'operasional']);
    $staf = activityPolicyUser('staf', ['staff_menus' => ['log_aktivitas']]);
    $compro = activityPolicyUser('admin_compro');

    expect(Gate::forUser($admin)->allows('activity.export'))->toBeTrue()
        ->and(Gate::forUser($manager)->allows('activity.export'))->toBeFalse()
        ->and(Gate::forUser($staf)->allows('activity.export'))->toBeFalse()
        ->and(Gate::forUser($compro)->allows('activity.export'))->toBeFalse();
});

test('log aktivitas tidak punya gate kelola', function () {
    expect(Gate::has('activity.create'))->toBeFalse()
        ->and(Gate::has('activity.update'))->toBeFalse()
        ->and(Gate::has('activity.delete'))->toBeFalse();
});
