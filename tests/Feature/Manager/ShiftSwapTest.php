<?php

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\LoginNotification;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function swapFixtures(): array
{
    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();
    $shift = Shift::create([
        'name' => 'Pagi Tukar',
        'start_time' => '07:00',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ]);
    $manager = User::factory()->create([
        'role' => 'manager',
        'division' => 'operasional',
        'branch_id' => null,
    ]);
    $staffA = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'staff_menus' => ['tukar_shift']]);
    $staffB = User::factory()->create(['role' => 'staf', 'branch_id' => $branch->id, 'staff_menus' => ['tukar_shift']]);
    $staffOther = User::factory()->create(['role' => 'staf', 'branch_id' => $otherBranch->id, 'staff_menus' => ['tukar_shift']]);
    $date = now()->addDay()->toDateString();

    $scheduleA = ShiftSchedule::create([
        'user_id' => $staffA->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => $date,
        'created_by' => $manager->id,
    ]);
    $scheduleB = ShiftSchedule::create([
        'user_id' => $staffB->id,
        'shift_id' => $shift->id,
        'branch_id' => $branch->id,
        'work_date' => $date,
        'created_by' => $manager->id,
    ]);

    return compact('branch', 'otherBranch', 'manager', 'staffA', 'staffB', 'staffOther', 'scheduleA', 'scheduleB', 'date');
}

test('staf tidak dapat mengajukan tukar lintas cabang', function () {
    $data = swapFixtures();
    $target = ShiftSchedule::create([
        'user_id' => $data['staffOther']->id,
        'shift_id' => $data['scheduleB']->shift_id,
        'branch_id' => $data['otherBranch']->id,
        'work_date' => $data['date'],
        'created_by' => $data['manager']->id,
    ]);

    $this->actingAs($data['staffA'])->post('/staff/shift-swaps', [
        'requester_schedule_id' => $data['scheduleA']->id,
        'target_schedule_id' => $target->id,
    ])->assertSessionHasErrors('target_schedule_id');
});

test('staf tidak dapat mengajukan tukar dengan role berbeda', function () {
    $data = swapFixtures();
    $managerSchedule = ShiftSchedule::create([
        'user_id' => $data['manager']->id,
        'shift_id' => $data['scheduleB']->shift_id,
        'branch_id' => null,
        'work_date' => $data['date'],
        'created_by' => $data['manager']->id,
    ]);

    $this->actingAs($data['staffA'])->post('/staff/shift-swaps', [
        'requester_schedule_id' => $data['scheduleA']->id,
        'target_schedule_id' => $managerSchedule->id,
    ])->assertSessionHasErrors('target_schedule_id');
});

test('pengajuan tukar valid membuat status menunggu dan notifikasi manager', function () {
    $data = swapFixtures();

    $this->actingAs($data['staffA'])->post('/staff/shift-swaps', [
        'requester_schedule_id' => $data['scheduleA']->id,
        'target_schedule_id' => $data['scheduleB']->id,
        'note' => 'Tukar jadwal.',
    ])->assertRedirect('/staff/shift-swaps')->assertSessionHasNoErrors();

    $this->assertDatabaseHas('shift_swap_requests', [
        'requester_schedule_id' => $data['scheduleA']->id,
        'target_schedule_id' => $data['scheduleB']->id,
        'status' => 'menunggu',
    ]);
    expect(LoginNotification::where('user_id', $data['manager']->id)->where('type', 'shift_swap')->exists())->toBeTrue();
});

test('manager menyetujui tukar dan user_id dua jadwal bertukar', function () {
    $data = swapFixtures();
    $this->actingAs($data['staffA'])->post('/staff/shift-swaps', [
        'requester_schedule_id' => $data['scheduleA']->id,
        'target_schedule_id' => $data['scheduleB']->id,
    ])->assertRedirect();
    $requestId = $this->app['db']->table('shift_swap_requests')->value('id');

    $this->actingAs($data['manager'])->post("/manager/shift-swaps/{$requestId}/approve")
        ->assertRedirect('/manager/shift-swaps')->assertSessionHasNoErrors();

    expect($data['scheduleA']->fresh()->user_id)->toBe($data['staffB']->id)
        ->and($data['scheduleB']->fresh()->user_id)->toBe($data['staffA']->id);
    $this->assertDatabaseHas('shift_swap_requests', ['id' => $requestId, 'status' => 'disetujui', 'decided_by' => $data['manager']->id]);
    expect(ActivityLog::where('subject_type', ShiftSchedule::class)->where('action', 'update')->whereIn('subject_id', [$data['scheduleA']->id, $data['scheduleB']->id])->count())->toBe(2)
        ->and(LoginNotification::where('type', 'shift_swap')->whereIn('user_id', [$data['staffA']->id, $data['staffB']->id])->count())->toBe(2);
});

test('manager menolak tukar dengan note dan jadwal tidak berubah', function () {
    $data = swapFixtures();
    $this->actingAs($data['staffA'])->post('/staff/shift-swaps', [
        'requester_schedule_id' => $data['scheduleA']->id,
        'target_schedule_id' => $data['scheduleB']->id,
    ])->assertRedirect();
    $requestId = $this->app['db']->table('shift_swap_requests')->value('id');

    $this->actingAs($data['manager'])->post("/manager/shift-swaps/{$requestId}/reject", ['note' => 'Tidak bisa.'])
        ->assertRedirect('/manager/shift-swaps')->assertSessionHasNoErrors();

    expect($data['scheduleA']->fresh()->user_id)->toBe($data['staffA']->id)
        ->and($data['scheduleB']->fresh()->user_id)->toBe($data['staffB']->id);
    $this->assertDatabaseHas('shift_swap_requests', ['id' => $requestId, 'status' => 'ditolak', 'note' => 'Tidak bisa.']);
});
