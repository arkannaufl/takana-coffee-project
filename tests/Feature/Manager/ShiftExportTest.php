<?php

use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/** @test */
function admin_can_export_shifts()
{
    $admin = User::factory()->create(['role' => 'admin']);
    Auth::login($admin);
    $response = $this->get('/exports/shifts');
    $response->assertOk();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $response->assertSee('Nama');
    $response->assertSee('Jam Mulai');
    $response->assertSee('Jam Selesai');
    $response->assertSee('Lewat Tengah Malam');
}

/** @test */
function manager_can_export_own_branch_schedules()
{
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => 1]);
    $shift = Shift::factory()->create();
    ShiftSchedule::factory()->create([
        'user_id' => $manager->id, // schedule belonging to manager itself (branch null)
        'shift_id' => $shift->id,
        'branch_id' => null,
        'work_date' => now()->addDays(1)->toDateString(),
    ]);
    Auth::login($manager);
    $response = $this->get('/exports/schedules');
    $response->assertOk();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $response->assertSee('Tanggal');
    $response->assertSee('Nama');
    $response->assertSee('Cabang');
    $response->assertSee('Shift');
}

/** @test */
function staff_cannot_export_shifts_or_schedules()
{
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => 1]);
    Auth::login($staff);
    $this->get('/exports/shifts')->assertForbidden();
    $this->get('/exports/schedules')->assertForbidden();
}
