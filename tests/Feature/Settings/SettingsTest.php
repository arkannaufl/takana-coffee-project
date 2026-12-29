<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function settingsActor(string $role, ?string $division = null): User
{
    return User::factory()->create([
        'role' => $role,
        'division' => $division,
        'is_active' => true,
        'branch_id' => Branch::factory()->create()->id,
    ]);
}

test('admin dan manager operasional dapat membuka halaman pengaturan', function () {
    $this->actingAs(settingsActor('admin'))->get(route('settings.index'))->assertOk()->assertSee('Pengaturan');

    $this->actingAs(settingsActor('manager', 'operasional'))->get(route('settings.index'))->assertOk();
});

test('manager non-operasional dan staf tidak dapat membuka pengaturan', function () {
    $this->actingAs(settingsActor('manager', 'keuangan'))->get(route('settings.index'))->assertForbidden();
    $this->actingAs(settingsActor('staf'))->get(route('settings.index'))->assertForbidden();
});

test('admin menyimpan batas telat check-in dan batas alasan checkout', function () {
    $this->actingAs(settingsActor('admin'))
        ->put(route('settings.update'), [
            'cuti_quota_days' => 12,
            'checkin_late_limit_minutes' => 45,
            'checkout_reason_grace_minutes' => 15,
            'checkout_max_days' => 3,
            'approval_threshold' => 1000000,
            'attendance_radius_default' => 150,
            'photo_retention_months' => 2,
            'item_photo_retention_months' => 12,
        ])
        ->assertRedirect(route('settings.index'));

    expect((int) setting('checkin_late_limit_minutes'))->toBe(45)
        ->and((int) setting('checkout_reason_grace_minutes'))->toBe(15)
        ->and((int) setting('checkout_max_days'))->toBe(3)
        ->and((int) setting('item_photo_retention_months'))->toBe(12);
});

test('manager operasional dapat menyimpan kuota cuti dan kriteria penilaian', function () {
    $this->actingAs(settingsActor('manager', 'operasional'))
        ->put(route('settings.update'), [
            'cuti_quota_days' => 14,
            'checkin_late_limit_minutes' => 30,
            'checkout_reason_grace_minutes' => 30,
            'checkout_max_days' => 7,
            'approval_threshold' => 1000000,
            'attendance_radius_default' => 150,
            'photo_retention_months' => 2,
            'item_photo_retention_months' => 12,
            'izin_with_attachment_exempts_quota' => '1',
            'evaluation_criteria' => "Kedisiplinan\nKualitas Kerja",
        ])
        ->assertRedirect(route('settings.index'));

    expect((int) setting('cuti_quota_days'))->toBe(14)
        ->and(setting('izin_with_attachment_exempts_quota'))->toBeTrue()
        ->and(setting('evaluation_criteria'))->toBe(['Kedisiplinan', 'Kualitas Kerja']);
});

test('nilai batas menit wajib angka dan tidak negatif', function () {
    $this->actingAs(settingsActor('admin'))
        ->put(route('settings.update'), [
            'cuti_quota_days' => 12,
            'checkin_late_limit_minutes' => -1,
            'checkout_reason_grace_minutes' => 'abc',
            'checkout_max_days' => 0,
            'approval_threshold' => 1000000,
            'attendance_radius_default' => 150,
            'photo_retention_months' => 2,
            'item_photo_retention_months' => 12,
        ])
        ->assertSessionHasErrors(['checkin_late_limit_minutes', 'checkout_reason_grace_minutes', 'checkout_max_days']);
});
