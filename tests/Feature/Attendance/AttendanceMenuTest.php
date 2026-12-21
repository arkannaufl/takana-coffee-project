<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('manager dan staf melihat tautan presensi valid', function () {
    $manager = User::factory()->create(['role' => 'manager', 'division' => 'operasional']);
    $staff = User::factory()->create(['role' => 'staf']);

    $this->actingAs($manager)->get('/manager/dashboard')
        ->assertSee(route('attendance.index'), false);
    $this->actingAs($staff)->get('/staff/dashboard')
        ->assertSee(route('attendance.index'), false);
});

test('admin tidak melihat tautan presensi', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/dashboard')
        ->assertDontSee('>Presensi<', false);
});
