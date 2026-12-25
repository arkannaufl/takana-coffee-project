<?php

use App\Models\Shift;
use App\Models\User;

function shiftManager(): User
{
    return User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
}

test('manager operasional bisa membuka daftar shift', function () {
    $this->actingAs(shiftManager())->get('/manager/shifts')->assertOk();
});

test('admin hanya bisa melihat daftar shift', function () {
    $admin = User::factory()->create(['role' => 'admin', 'division' => null]);

    $this->actingAs($admin)->get('/manager/shifts')->assertOk()
        ->assertDontSee('data-modal-open="shift-modal"', false);
});

test('manager operasional bisa membuat shift', function () {
    $this->actingAs(shiftManager())->post('/manager/shifts', [
        'name' => 'Pagi',
        'start_time' => '07:00',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ])->assertRedirect('/manager/shifts')->assertSessionHasNoErrors();

    expect(Shift::where('name', 'Pagi')->exists())->toBeTrue();
});

test('shift malam melewati tengah malam tersimpan', function () {
    $this->actingAs(shiftManager())->post('/manager/shifts', [
        'name' => 'Malam',
        'start_time' => '20:00',
        'end_time' => '00:00',
        'crosses_midnight' => true,
    ])->assertSessionHasNoErrors();

    expect(Shift::where('name', 'Malam')->sole()->crosses_midnight)->toBeTrue();
});

test('nama shift ganda ditolak', function () {
    $manager = shiftManager();
    Shift::create(['name' => 'Pagi', 'start_time' => '07:00', 'end_time' => '16:00', 'crosses_midnight' => false]);

    $this->actingAs($manager)->post('/manager/shifts', [
        'name' => 'Pagi',
        'start_time' => '08:00',
        'end_time' => '17:00',
        'crosses_midnight' => false,
    ])->assertSessionHasErrors('name');
});

test('jam shift harus berformat H:i', function () {
    $this->actingAs(shiftManager())->post('/manager/shifts', [
        'name' => 'Siang',
        'start_time' => 'jam sembilan',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ])->assertSessionHasErrors('start_time');
});

test('manager divisi lain tidak bisa membuat shift', function () {
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'keuangan']);

    $this->actingAs($manager)->post('/manager/shifts', [
        'name' => 'Pagi',
        'start_time' => '07:00',
        'end_time' => '16:00',
        'crosses_midnight' => false,
    ])->assertForbidden();
});

test('staf tidak bisa membuka shift', function () {
    $staf = User::factory()->create(['role' => 'staf']);

    $this->actingAs($staf)->get('/manager/shifts')->assertForbidden();
});

test('manager operasional bisa mengubah dan menghapus shift', function () {
    $manager = shiftManager();
    $shift = Shift::create(['name' => 'Pagi', 'start_time' => '07:00', 'end_time' => '16:00', 'crosses_midnight' => false]);

    $this->actingAs($manager)->get('/manager/shifts')->assertOk()
        ->assertSee(route('shifts.update', $shift), false);

    $this->actingAs($manager)->put("/manager/shifts/{$shift->id}", [
        'name' => 'Pagi Baru',
        'start_time' => '06:00',
        'end_time' => '15:00',
        'crosses_midnight' => false,
    ])->assertSessionHasNoErrors();

    expect($shift->fresh()->name)->toBe('Pagi Baru');

    $this->actingAs($manager)->delete("/manager/shifts/{$shift->id}")->assertRedirect('/manager/shifts');

    expect(Shift::find($shift->id))->toBeNull();
});
