<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('staf melihat tautan presensi dan cuti valid', function () {
    $staff = User::factory()->create(['role' => 'staf']);

    $this->actingAs($staff)->get('/staff/dashboard')
        ->assertSee(route('attendance.index'), false)
        ->assertSee(route('leaves.index'), false);
});

test('manager tidak melihat tautan presensi maupun cuti', function () {
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);

    $this->actingAs($manager)->get('/manager/dashboard')
        ->assertDontSee('>Presensi<', false)
        ->assertDontSee('>Cuti & Izin<', false);
});

test('admin tidak melihat tautan presensi', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/dashboard')
        ->assertDontSee('>Presensi<', false);
});
