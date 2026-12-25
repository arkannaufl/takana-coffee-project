<?php

use App\Models\Branch;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function adminTransfer(): User
{
    return User::factory()->create(['role' => 'admin']);
}

it('membuka form transfer sebagai modal di daftar transfer', function () {
    $cabang = Branch::factory()->create(['name' => 'Takana Pusat']);
    Item::factory()->create(['name' => 'Biji Arabika']);

    $html = $this->actingAs(adminTransfer())->get(route('transfers.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-modal="transfer-modal"')
        ->toContain('data-modal-open="transfer-modal"')
        ->toContain('Kirim transfer')
        ->toContain(route('transfers.store'))
        ->toContain('Biji Arabika')
        ->toContain($cabang->name);
});

it('halaman penuh transfer sudah tidak ada', function () {
    Branch::factory()->count(2)->create();
    Item::factory()->create(['name' => 'Cup 12oz']);

    $this->actingAs(adminTransfer())->get('/transfers/create')->assertNotFound();
});
