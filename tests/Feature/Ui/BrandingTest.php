<?php

use App\Models\User;

it('memakai logo Takana sebagai favicon di halaman masuk', function () {
    $html = $this->get(route('login'))->assertOk()->getContent();

    expect($html)
        ->toContain('favicon.ico')
        ->toContain('images/logo/favicon-32.png')
        ->toContain('images/logo/takana_logo-180.png');
});

it('memakai logo Takana sebagai favicon di halaman aplikasi', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)->get(route('items.index'))->assertOk()->getContent();

    expect($html)->toContain('favicon.ico')
        ->and(file_exists(public_path('favicon.ico')))->toBeTrue()
        ->and(file_exists(public_path('images/logo/favicon-32.png')))->toBeTrue();
});
