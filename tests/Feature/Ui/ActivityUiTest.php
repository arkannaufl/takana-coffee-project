<?php

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menampilkan log aktivitas dengan filter dan badge aksi', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    ActivityLog::query()->create([
        'user_id' => $admin->id,
        'action' => 'update',
        'subject_type' => User::class,
        'subject_id' => $admin->id,
        'description' => 'Uji log aktivitas',
        'old_values' => ['name' => 'Lama'],
        'new_values' => ['name' => 'Baru'],
        'ip' => '127.0.0.1',
    ]);

    $html = $this->actingAs($admin)->get(route('activity.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-filter="activity"')
        ->toContain('data-activity-row=')
        ->toContain('Uji log aktivitas');
});

it('menampilkan detail log sebagai modal dengan tabel perubahan sebelum dan sesudah', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $log = ActivityLog::query()->create([
        'user_id' => $admin->id,
        'action' => 'update',
        'subject_type' => User::class,
        'subject_id' => $admin->id,
        'description' => 'Uji detail log',
        'old_values' => ['name' => 'Lama'],
        'new_values' => ['name' => 'Baru'],
        'ip' => '127.0.0.1',
    ]);

    $html = $this->actingAs($admin)->get(route('activity.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-modal="activity-detail"')
        ->toContain('data-detail-field="pengguna"')
        ->toContain('Sebelum')
        ->toContain('Sesudah')
        ->toContain('Lama')
        ->toContain('Baru');

    // Halaman detail terpisah sudah tidak ada.
    expect(Route::has('activity.show'))->toBeFalse();
});

it('menampilkan daftar SOP dengan filter dan badge status', function () {
    $manager = User::factory()->create([
        'role' => 'manager',
        'division' => 'operasional',
        'is_active' => true,
    ]);

    $html = $this->actingAs($manager)->get(route('sop.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-filter="sop"')
        ->toContain('SOP')
        ->toContain('Export XLSX');
});
