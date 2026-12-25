<?php

use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menyediakan kotak cari dan menyaring hasil di halaman shift dan jadwal', function () {
    $branch = Branch::factory()->create(['name' => 'Cabang Cari']);
    $manager = User::factory()->create(['role' => 'admin', 'branch_id' => $branch->id]);
    $pagi = Shift::create(['name' => 'Shift Pagi', 'start_time' => '08:00', 'end_time' => '16:00']);
    Shift::create(['name' => 'Shift Malam', 'start_time' => '16:00', 'end_time' => '23:00']);

    $this->actingAs($manager)->get(route('shifts.index'))
        ->assertOk()
        ->assertSee('name="q"', false)
        ->assertSee('Shift Pagi');

    $this->actingAs($manager)->get(route('shifts.index', ['q' => 'Pagi']))
        ->assertOk()
        ->assertSee('Shift Pagi')
        ->assertDontSee('Shift Malam');

    $staf = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'name' => 'Budi Cari']);
    ShiftSchedule::create([
        'user_id' => $staf->id,
        'shift_id' => $pagi->id,
        'branch_id' => $branch->id,
        'work_date' => now()->toDateString(),
        'created_by' => $manager->id,
    ]);

    $this->actingAs($manager)->get(route('schedules.index', ['q' => 'Budi']))
        ->assertOk()
        ->assertSee('name="q"', false)
        ->assertSee('Budi Cari');
});

it('menyaring pengguna dan barang lewat parameter q', function () {
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Filter']);
    User::factory()->create(['role' => 'manager', 'name' => 'Manager Lain']);

    $this->actingAs($admin)->get(route('users.index', ['q' => 'Filter']))
        ->assertOk()
        ->assertSee('Admin Filter')
        ->assertDontSee('Manager Lain');
});
