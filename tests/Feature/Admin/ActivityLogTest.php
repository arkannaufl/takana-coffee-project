<?php

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Item;
use App\Models\User;

test('membuat cabang tercatat sebagai log create', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post(route('branches.store'), [
        'name' => 'Cabang Log Uji',
        'address' => 'Jl. Uji No. 1',
        'latitude' => -6.2,
        'longitude' => 106.8,
        'radius_m' => 150,
        'is_active' => true,
    ])->assertRedirect(route('branches.index'));

    $branch = Branch::where('name', 'Cabang Log Uji')->firstOrFail();
    $log = ActivityLog::where('subject_type', Branch::class)->where('subject_id', $branch->id)->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log->action)->toBe('create')
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->new_values['name'])->toBe('Cabang Log Uji')
        ->and($log->old_values)->toBeNull();
});

test('mengubah barang mencatat harga lama dan baru', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $item = Item::factory()->create(['package_qty' => 12, 'package_price' => 120000]);

    $this->actingAs($admin)->put(route('items.update', $item), [
        'name' => $item->name,
        'unit' => $item->unit->value,
        'package_qty' => 12,
        'package_price' => 180000,
        'min_stock' => 10,
        'is_active' => true,
    ])->assertRedirect(route('items.index'));

    $log = ActivityLog::where('subject_type', Item::class)->where('subject_id', $item->id)
        ->where('action', 'update')->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and((float) $log->old_values['package_price'])->toBe(120000.0)
        ->and((float) $log->new_values['package_price'])->toBe(180000.0)
        ->and((float) $log->new_values['unit_price'])->toBe(15000.0);
});

test('menghapus barang menyimpan snapshot lengkap di old_values', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $item = Item::factory()->create(['name' => 'Barang Akan Dihapus', 'package_price' => 90000]);

    $this->actingAs($admin)->delete(route('items.destroy', $item))
        ->assertRedirect(route('items.index'));

    expect(Item::find($item->id))->toBeNull();

    $log = ActivityLog::where('subject_type', Item::class)->where('subject_id', $item->id)
        ->where('action', 'delete')->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log->old_values['name'])->toBe('Barang Akan Dihapus')
        ->and((float) $log->old_values['package_price'])->toBe(90000.0)
        ->and($log->new_values)->toBeNull();
});

test('update tanpa perubahan tidak menulis log', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $item = Item::factory()->create();

    $this->actingAs($admin);
    $before = ActivityLog::count();
    $item->update(['name' => $item->name]);

    expect(ActivityLog::count())->toBe($before);
});
