<?php

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;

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

test('saldo dibuat lazy dengan kuota setting dan idempotent per tahun', function () {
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

test('saldo menghitung sisa dan penanda melewati kuota', function () {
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

test('staf hanya melihat saldo sendiri', function () {
    $user = balanceUser();
    $other = balanceUser();

    $this->actingAs($user)->get(route('leaves.balance'))->assertOk();
    $response = $this->actingAs($user)->get(route('leaves.balance', ['user' => $other->id]));

    $response->assertForbidden();
});

test('admin dapat mengubah kuota positif dan perubahan tercatat', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $employee = balanceUser();

    $this->actingAs($admin)
        ->put(route('leaves.balance.update', $employee), [
            'year' => 2026,
            'quota_days' => 18,
        ])
        ->assertRedirect(route('leaves.balance', ['user' => $employee->id, 'year' => 2026]));

    expect(LeaveBalance::query()->where('user_id', $employee->id)->sole()->quota_days)->toBe(18)
        ->and(ActivityLog::query()->where('subject_type', LeaveBalance::class)->where('subject_id', LeaveBalance::query()->where('user_id', $employee->id)->sole()->id)->exists())->toBeTrue();
});

test('non-admin tidak dapat mengubah kuota dan kuota wajib positif integer', function () {
    $user = balanceUser();
    $other = balanceUser();

    $this->actingAs($user)
        ->put(route('leaves.balance.update', $other), ['year' => 2026, 'quota_days' => 0])
        ->assertForbidden();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $this->actingAs($admin)
        ->put(route('leaves.balance.update', $other), ['year' => 2026, 'quota_days' => 0])
        ->assertSessionHasErrors('quota_days');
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

test('halaman daftar dan form menampilkan saldo tahun berjalan', function () {
    $user = balanceUser();

    $this->actingAs($user)
        ->get(route('leaves.index'))
        ->assertOk()
        ->assertSee('Saldo tahun berjalan', false)
        ->assertSee('12 hari', false);

    $this->actingAs($user)
        ->get(route('leaves.create'))
        ->assertOk()
        ->assertSee('Saldo tahun berjalan', false)
        ->assertSee('12 hari', false);
});
