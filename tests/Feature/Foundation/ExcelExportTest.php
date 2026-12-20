<?php

use App\Models\User;

test('export cabang menghasilkan berkas xlsx', function () {
    $this->seed();
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->get('/exports/branches');

    $response->assertOk();
    expect($response->headers->get('content-type'))
        ->toContain('spreadsheetml.sheet')
        ->and(substr($response->streamedContent(), 0, 2))->toBe('PK');
});

test('role tanpa akses tidak bisa export', function () {
    $this->actingAs(User::factory()->create(['role' => 'staf']))
        ->get('/exports/branches')->assertForbidden();
});
