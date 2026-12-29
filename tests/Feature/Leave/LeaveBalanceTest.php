<?php

use App\Models\Branch;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

function balanceUser(array $attributes = []): User
{
    $branch = Branch::factory()->create();

    return User::factory()->create(array_merge([
        'role' => 'staf',
        'branch_id' => $branch->id,
        'is_active' => true,
    ], $attributes));
}

test('kuota dibuat lazy dengan kuota setting dan idempotent per tahun', function () {
    $user = balanceUser();
    $service = app(LeaveBalanceService::class);

    $balance = $service->forUser($user, 2026);
    $sameBalance = $service->forUser($user, 2026);
    $nextYear = $service->forUser($user, 2027);

    expect($balance->id)->toBe($sameBalance->id)
        ->and($balance->quota_days)->toBe(12)
        ->and($balance->used_days)->toBe(0)
        ->and($nextYear->id)->not->toBe($balance->id)
        ->and(LeaveBalance::query()->where('user_id', $user->id)->count())->toBe(2);
});

test('kuota menghitung sisa dan penanda melewati kuota', function () {
    $user = balanceUser();
    $balance = LeaveBalance::create([
        'user_id' => $user->id,
        'year' => 2026,
        'quota_days' => 12,
        'used_days' => 10,
    ]);
    $service = app(LeaveBalanceService::class);

    expect($service->remainingDays($balance))->toBe(2)
        ->and($service->isBeyondBalance($balance, 2))->toBeFalse()
        ->and($service->isBeyondBalance($balance, 3))->toBeTrue();
});

test('staf hanya melihat kuota sendiri', function () {
    $user = balanceUser();
    $other = balanceUser();

    $this->actingAs($user)->get(route('leaves.balance'))->assertOk();
    $response = $this->actingAs($user)->get(route('leaves.balance', ['user' => $other->id]));

    $response->assertForbidden();
});

test('pengaturan kuota menimpa kuota semua staf dan mempertahankan pemakaian', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $satu = balanceUser();
    $dua = balanceUser();

    LeaveBalance::create(['user_id' => $satu->id, 'year' => now()->year, 'quota_days' => 12, 'used_days' => 3]);
    LeaveBalance::create(['user_id' => $dua->id, 'year' => now()->year, 'quota_days' => 12, 'used_days' => 0]);

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'cuti_quota_days' => 4,
            'checkin_late_limit_minutes' => 30,
            'checkout_reason_grace_minutes' => 30,
            'checkout_max_days' => 7,
            'approval_threshold' => 1000000,
            'attendance_radius_default' => 150,
            'photo_retention_months' => 2,
            'item_photo_retention_months' => 12,
        ])
        ->assertRedirect(route('settings.index'));

    $balanceSatu = LeaveBalance::query()->where('user_id', $satu->id)->sole();
    $balanceDua = LeaveBalance::query()->where('user_id', $dua->id)->sole();

    expect($balanceSatu->quota_days)->toBe(4)
        ->and($balanceSatu->used_days)->toBe(3)
        ->and($balanceSatu->remainingDays())->toBe(1)
        ->and($balanceDua->quota_days)->toBe(4)
        ->and($balanceDua->remainingDays())->toBe(4);
});

test('kuota cuti tidak dapat diubah lewat rute khusus per user lagi', function () {
    expect(Route::has('leaves.balance.update'))->toBeFalse();
});

test('pengajuan melampaui saldo tetap tersimpan dengan penanda beyond balance', function () {
    $user = balanceUser();
    LeaveBalance::create([
        'user_id' => $user->id,
        'year' => 2026,
        'quota_days' => 1,
        'used_days' => 1,
    ]);

    $this->actingAs($user)
        ->post(route('leaves.store'), [
            'type' => 'cuti',
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-23',
            'reason' => 'Keperluan keluarga penting',
        ])
        ->assertRedirect(route('leaves.index'));

    expect(LeaveRequest::query()->sole()->is_beyond_balance)->toBeTrue();
});

test('daftar dan modal pengajuan menampilkan kuota tahun berjalan', function () {
    $user = balanceUser();

    // Daftar memuat saldo di kartu ringkasan sekaligus di dalam modal pengajuan.
    $this->actingAs($user)
        ->get(route('leaves.index'))
        ->assertOk()
        ->assertSee('Kuota tahun berjalan', false)
        ->assertSee('12 hari', false)
        ->assertSee('data-modal="cuti-modal"', false);
});
