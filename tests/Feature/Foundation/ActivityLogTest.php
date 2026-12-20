<?php

use App\Models\ActivityLog;
use App\Models\User;

test('perubahan nomor telepon tercatat nilai lama dan baru', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staf = User::factory()->create(['role' => 'staf', 'phone' => '08227281889']);

    $this->actingAs($admin);
    $staf->update(['phone' => '08123456789']);

    $log = ActivityLog::where('subject_id', $staf->id)->where('subject_type', User::class)->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log->old_values['phone'])->toBe('08227281889')
        ->and($log->new_values['phone'])->toBe('08123456789')
        ->and($log->user_id)->toBe($admin->id);
});

test('log hanya terlihat oleh pemiliknya kecuali admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staf = User::factory()->create(['role' => 'staf']);
    $lain = User::factory()->create(['role' => 'staf']);

    ActivityLog::create(['user_id' => $staf->id, 'action' => 'update', 'description' => 'uji']);

    expect(ActivityLog::visibleTo($admin)->where('description', 'uji')->count())->toBe(1)
        ->and(ActivityLog::visibleTo($staf)->where('description', 'uji')->count())->toBe(1)
        ->and(ActivityLog::visibleTo($lain)->where('description', 'uji')->count())->toBe(0);
});
