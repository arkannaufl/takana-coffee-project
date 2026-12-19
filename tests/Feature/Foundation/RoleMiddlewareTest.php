<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('middleware role menerima lebih dari satu role', function () {
    Route::middleware(['web', 'auth', 'role:admin,manager'])->get('/_uji-role', fn () => 'ok');

    $this->actingAs(User::factory()->create(['role' => 'manager']))->get('/_uji-role')->assertOk();
    $this->actingAs(User::factory()->create(['role' => 'staf']))->get('/_uji-role')->assertForbidden();
});
