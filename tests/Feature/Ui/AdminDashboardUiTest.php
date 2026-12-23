<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function adminDashFixtures(): array
{
    $admin = User::factory()->create(['role' => 'admin']);
    $branch = Branch::factory()->create(['name' => 'Cabang Admin', 'is_active' => true]);
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id]);

    Attendance::create([
        'user_id' => $staff->id,
        'branch_id' => $branch->id,
        'work_date' => today(),
        'status' => 'hadir',
        'check_in_at' => now()->setTime(7, 50),
    ]);

    return compact('admin', 'branch', 'staff');
}

it('menampilkan kartu jumlah pengguna dan cabang aktif', function () {
    $data = adminDashFixtures();

    $html = $this->actingAs($data['admin'])->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-metric="users"')
        ->toContain('data-metric="branches"')
        ->toContain('data-metric="attendance-today"');
});

it('menampilkan tren presensi tujuh hari dengan batang svg', function () {
    $data = adminDashFixtures();

    $html = $this->actingAs($data['admin'])->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-chart="attendance-trend"')
        ->toContain('<svg')
        ->and(substr_count($html, 'data-bar="'))->toBe(7);
});
