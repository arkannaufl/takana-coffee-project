<?php

use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Cabang Jadwal Uji']);
    $this->shift = Shift::create(['name' => 'Pagi Uji', 'start_time' => '08:00', 'end_time' => '16:00', 'crosses_midnight' => false]);
    $this->ops = User::factory()->create([
        'role' => 'manager', 'division' => 'operasional',
        'branch_id' => $this->branch->id, 'is_active' => true,
    ]);
    $this->staff = User::factory()->create([
        'role' => 'staf', 'branch_id' => $this->branch->id, 'is_active' => true,
    ]);
});

test('modal jadwal di daftar menampilkan pilihan cabang sejak awal', function () {
    $this->actingAs($this->ops)
        ->get(route('schedules.index'))
        ->assertOk()
        ->assertSee('data-modal="jadwal-modal"', false)
        ->assertSee('name="branch_id"', false)
        ->assertSee('Cabang');
});

test('manager operasional membuat jadwal staf tanpa gagal validasi cabang', function () {
    $this->actingAs($this->ops)
        ->post(route('schedules.store'), [
            'user_id' => $this->staff->id,
            'shift_id' => $this->shift->id,
            'branch_id' => $this->branch->id,
            'work_date' => now()->addDay()->toDateString(),
        ])
        ->assertRedirect(route('schedules.index'))
        ->assertSessionHas('status', 'Jadwal berhasil disimpan.');

    expect(ShiftSchedule::where('user_id', $this->staff->id)->exists())->toBeTrue();
});

test('jadwal staf tanpa cabang ditolak dengan pesan jelas', function () {
    $this->actingAs($this->ops)
        ->from(route('schedules.index'))
        ->post(route('schedules.store'), [
            'user_id' => $this->staff->id,
            'shift_id' => $this->shift->id,
            'branch_id' => '',
            'work_date' => now()->addDay()->toDateString(),
        ])
        ->assertRedirect(route('schedules.index'));

    $this->actingAs($this->ops)
        ->get(route('schedules.index'))
        ->assertSee('Cabang wajib dipilih untuk staf.');
});
