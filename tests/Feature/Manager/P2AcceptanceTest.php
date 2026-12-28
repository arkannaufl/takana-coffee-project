<?php

use App\Models\Branch;
use App\Models\LoginNotification;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('alur penuh P2 membuat jadwal menukar shift dan mengirim notifikasi', function () {
    $branch = Branch::factory()->create();
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $branch->id]);
    $leader = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'is_leader' => true, 'staff_menus' => ['tukar_shift']]);
    $staff = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'staff_menus' => ['tukar_shift']]);
    $shift = Shift::create(['name' => 'Pagi Acceptance', 'start_time' => '07:00', 'end_time' => '16:00', 'crosses_midnight' => false]);
    $date = now()->addDay()->toDateString();

    $this->actingAs($manager)->post('/manager/schedules', [
        'user_id' => $leader->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => $date,
    ])->assertRedirect('/manager/schedules');
    $this->actingAs($manager)->post('/manager/schedules', [
        'user_id' => $staff->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => $date,
    ])->assertRedirect('/manager/schedules');

    $leaderSchedule = ShiftSchedule::where('user_id', $leader->id)->sole();
    $staffSchedule = ShiftSchedule::where('user_id', $staff->id)->sole();

    $this->actingAs($staff)->post('/staff/shift-swaps', [
        'requester_schedule_id' => $staffSchedule->id,
        'target_schedule_id' => $leaderSchedule->id,
    ])->assertRedirect('/staff/shift-swaps');
    $swapId = $this->app['db']->table('shift_swap_requests')->value('id');

    $this->actingAs($manager)->post("/manager/shift-swaps/{$swapId}/approve")
        ->assertRedirect('/manager/shift-swaps');

    expect($leaderSchedule->fresh()->user_id)->toBe($staff->id)
        ->and($staffSchedule->fresh()->user_id)->toBe($leader->id);
    expect(LoginNotification::where('type', 'shift_swap')->whereIn('user_id', [$leader->id, $staff->id])->count())->toBe(2);
});

test('admin hanya melihat jadwal dan tidak dapat menyusun jadwal manager', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $ops = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $finance = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);
    $shift = Shift::create(['name' => 'Siang Acceptance', 'start_time' => '11:00', 'end_time' => '20:00', 'crosses_midnight' => false]);

    $this->actingAs($admin)->get('/manager/schedules')->assertOk();
    $this->actingAs($admin)->post('/manager/schedules', [
        'user_id' => $finance->id,
        'shift_id' => $shift->id,
        'branch_id' => null,
        'work_date' => now()->addDay()->toDateString(),
    ])->assertForbidden();

    $schedule = ShiftSchedule::create([
        'user_id' => $finance->id,
        'shift_id' => $shift->id,
        'branch_id' => null,
        'work_date' => now()->addDay()->toDateString(),
        'created_by' => $admin->id,
    ]);

    $this->actingAs($ops)->put("/manager/schedules/{$schedule->id}", [
        'user_id' => $finance->id,
        'shift_id' => $shift->id,
        'branch_id' => null,
        'work_date' => now()->addDay()->toDateString(),
    ])->assertForbidden();
});

test('guard P2 menolak jadwal masa lalu double booking dan tukar lintas cabang', function () {
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => $branchA->id]);
    $staffA = User::factory()->create(['role' => 'staf', 'branch_id' => $branchA->id, 'staff_menus' => ['tukar_shift']]);
    $staffB = User::factory()->create(['role' => 'staf', 'branch_id' => $branchB->id, 'staff_menus' => ['tukar_shift']]);
    $shift = Shift::create(['name' => 'Malam Acceptance', 'start_time' => '20:00', 'end_time' => '00:00', 'crosses_midnight' => true]);

    $this->actingAs($manager)->post('/manager/schedules', [
        'user_id' => $staffA->id,
        'shift_id' => $shift->id,
        'branch_id' => $branchA->id,
        'work_date' => now()->subDay()->toDateString(),
    ])->assertSessionHasErrors('work_date');

    $this->actingAs($manager)->post('/manager/schedules', [
        'user_id' => $staffA->id,
        'shift_id' => $shift->id,
        'branch_id' => $branchA->id,
        'work_date' => now()->addDay()->toDateString(),
    ])->assertRedirect();
    $scheduleA = ShiftSchedule::where('user_id', $staffA->id)->sole();
    $scheduleB = ShiftSchedule::create([
        'user_id' => $staffB->id,
        'shift_id' => $shift->id,
        'branch_id' => $branchB->id,
        'work_date' => now()->addDay()->toDateString(),
        'created_by' => $manager->id,
    ]);

    $this->actingAs($staffA)->post('/staff/shift-swaps', [
        'requester_schedule_id' => $scheduleA->id,
        'target_schedule_id' => $scheduleB->id,
    ])->assertSessionHasErrors('target_schedule_id');
});
