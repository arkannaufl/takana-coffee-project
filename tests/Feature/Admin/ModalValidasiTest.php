<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('modal tambah cabang menampilkan pesan validasi inline', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('branches.index'))
        ->post(route('branches.store'), ['name' => '', 'latitude' => '', 'longitude' => '', 'radius_m' => ''])
        ->assertRedirect(route('branches.index'))
        ->assertSessionHasErrors('name');

    // assertSessionHasErrors menutup sesi request pertama, jadi POST diulang sebelum GET.
    $this->actingAs($admin)
        ->from(route('branches.index'))
        ->post(route('branches.store'), ['name' => '', 'latitude' => '', 'longitude' => '', 'radius_m' => '']);
    $this->actingAs($admin)->get(route('branches.index'))
        ->assertOk()
        ->assertSee('Nama cabang wajib diisi.')
        ->assertSee('data-modal-auto-open', false);
});
