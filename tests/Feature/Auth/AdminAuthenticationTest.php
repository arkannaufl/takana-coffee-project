<?php

use App\Models\User;

test('admin can view the login page', function () {
    $this->get('/login')->assertOk()->assertSee('Masukkan email dan kata sandi Anda');
});

test('admin can login and access the admin dashboard', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'employee_id' => null,
        'branch' => null,
        'division' => null,
    ]);

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])
        ->assertRedirect('/admin/dashboard');

    $this->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Dashboard Admin');
});

test('non admin account cannot login through admin authentication', function () {
    $manager = User::factory()->create([
        'role' => 'manager',
        'branch' => 'Dago',
        'division' => 'Oprasional',
    ]);

    $this->from('/login')->post('/login', [
        'email' => $manager->email,
        'password' => 'password',
    ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('authenticated non admin cannot access admin dashboard', function () {
    $manager = User::factory()->create([
        'role' => 'manager',
        'branch' => 'Dago',
        'division' => 'Oprasional',
    ]);

    $this->actingAs($manager)
        ->get('/admin/dashboard')
        ->assertForbidden();
});
