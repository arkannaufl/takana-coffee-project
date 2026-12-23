<?php

use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->shift = Shift::create(['name' => 'Pagi Uji 2', 'start_time' => '08:00', 'end_time' => '16:00', 'crosses_midnight' => false]);
    $this->ops = User::factory()->create([
        'role' => 'manager', 'division' => 'operasional',
        'branch_id' => $this->branch->id, 'is_active' => true,
    ]);
    $this->staff = User::factory()->create([
        'role' => 'staf', 'branch_id' => $this->branch->id, 'is_active' => true,
    ]);
});

test('staf yang sama boleh dijadwalkan pada tanggal berbeda', function () {
    $this->actingAs($this->ops)->post(route('schedules.store'), [
        'user_id' => $this->staff->id,
        'shift_id' => $this->shift->id,
        'branch_id' => $this->branch->id,
        'work_date' => now()->addDay()->toDateString(),
    ])->assertRedirect(route('schedules.index'));

    $this->actingAs($this->ops)->post(route('schedules.store'), [
        'user_id' => $this->staff->id,
        'shift_id' => $this->shift->id,
        'branch_id' => $this->branch->id,
        'work_date' => now()->addDays(2)->toDateString(),
    ])->assertRedirect(route('schedules.index'));

    expect(ShiftSchedule::where('user_id', $this->staff->id)->count())->toBe(2);
});

test('staf yang sama tidak boleh dijadwalkan dua kali pada tanggal sama', function () {
    $this->actingAs($this->ops)->post(route('schedules.store'), [
        'user_id' => $this->staff->id,
        'shift_id' => $this->shift->id,
        'branch_id' => $this->branch->id,
        'work_date' => now()->addDay()->toDateString(),
    ])->assertRedirect(route('schedules.index'));

    $this->actingAs($this->ops)
        ->from(route('schedules.create'))
        ->post(route('schedules.store'), [
            'user_id' => $this->staff->id,
            'shift_id' => $this->shift->id,
            'branch_id' => $this->branch->id,
            'work_date' => now()->addDay()->toDateString(),
        ])
        ->assertRedirect(route('schedules.create'))
        ->assertSessionHasErrors('user_id');

    expect(ShiftSchedule::where('user_id', $this->staff->id)->count())->toBe(1);
});
