<?php

use App\Models\User;

dataset('role-dashboards', [
    ['admin', '/admin/dashboard', 'Dashboard Admin'],
    ['manager', '/manager/dashboard', 'Dashboard Manager'],
    ['staf', '/staff/dashboard', 'Dashboard Staf'],
    ['admin_compro', '/compro/dashboard', 'Dashboard Company Profile'],
]);

test('setiap role login dan mendarat di dashboard-nya', function (string $role, string $path, string $heading) {
    $user = User::factory()->create(['role' => $role, 'password' => 'password']);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($path);

    $this->get($path)->assertOk()->assertSee($heading);
})->with('role-dashboards');

test('role tidak bisa membuka dashboard role lain', function () {
    $staf = User::factory()->create(['role' => 'staf']);

    $this->actingAs($staf)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($staf)->get('/manager/dashboard')->assertForbidden();
});

test('root mengarahkan ke dashboard sesuai role', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin_compro']))
        ->get('/')->assertRedirect('/compro/dashboard');
});
