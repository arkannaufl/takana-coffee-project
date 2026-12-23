<?php

use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\ShiftSwapRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function swapCrossFixtures(): array
{
    $branch = Branch::factory()->create();
    $shift = Shift::create(['name' => 'Pagi Silang', 'start_time' => '07:00', 'end_time' => '16:00', 'crosses_midnight' => false]);
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional', 'branch_id' => null]);
    $staffA = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'staff_menus' => ['tukar_shift']]);
    $staffB = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'staff_menus' => ['tukar_shift']]);

    $scheduleA = ShiftSchedule::create([
        'user_id' => $staffA->id, 'shift_id' => $shift->id, 'branch_id' => $branch->id,
        'work_date' => now()->addDay()->toDateString(), 'created_by' => $manager->id,
    ]);
    $scheduleB = ShiftSchedule::create([
        'user_id' => $staffB->id, 'shift_id' => $shift->id, 'branch_id' => $branch->id,
        'work_date' => now()->addDays(2)->toDateString(), 'created_by' => $manager->id,
    ]);

    return compact('branch', 'shift', 'manager', 'staffA', 'staffB', 'scheduleA', 'scheduleB');
}

test('approve tukar lintas tanggal menukar user_id tanpa 500', function () {
    $d = swapCrossFixtures();

    $swap = ShiftSwapRequest::create([
        'requester_schedule_id' => $d['scheduleA']->id,
        'target_schedule_id' => $d['scheduleB']->id,
        'status' => 'menunggu',
    ]);

    $this->actingAs($d['manager'])
        ->post("/manager/shift-swaps/{$swap->id}/approve")
        ->assertRedirect('/manager/shift-swaps')
        ->assertSessionHasNoErrors();

    expect($d['scheduleA']->fresh()->user_id)->toBe($d['staffB']->id)
        ->and($d['scheduleB']->fresh()->user_id)->toBe($d['staffA']->id)
        ->and($swap->fresh()->status)->toBe('disetujui');
});

test('approve tukar yang bentrok dengan jadwal lain ditolak rapi, bukan error 500', function () {
    $d = swapCrossFixtures();

    // staffB sudah punya jadwal lain pada tanggal jadwal staffA -> bentrok unique.
    ShiftSchedule::create([
        'user_id' => $d['staffB']->id, 'shift_id' => $d['shift']->id, 'branch_id' => $d['branch']->id,
        'work_date' => $d['scheduleA']->work_date->toDateString(), 'created_by' => $d['manager']->id,
    ]);

    $swap = ShiftSwapRequest::create([
        'requester_schedule_id' => $d['scheduleA']->id,
        'target_schedule_id' => $d['scheduleB']->id,
        'status' => 'menunggu',
    ]);

    $this->actingAs($d['manager'])
        ->post("/manager/shift-swaps/{$swap->id}/approve")
        ->assertRedirect('/manager/shift-swaps')
        ->assertSessionHasErrors('approve');

    expect($d['scheduleA']->fresh()->user_id)->toBe($d['staffA']->id)
        ->and($d['scheduleB']->fresh()->user_id)->toBe($d['staffB']->id)
        ->and($swap->fresh()->status)->toBe('menunggu');
});

test('approve tukar tidak membuat pengguna sementara', function () {
    $d = swapCrossFixtures();
    $before = User::count();

    $swap = ShiftSwapRequest::create([
        'requester_schedule_id' => $d['scheduleA']->id,
        'target_schedule_id' => $d['scheduleB']->id,
        'status' => 'menunggu',
    ]);

    $this->actingAs($d['manager'])->post("/manager/shift-swaps/{$swap->id}/approve");

    expect(User::count())->toBe($before);
});
