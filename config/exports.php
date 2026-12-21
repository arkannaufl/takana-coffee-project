<?php

use App\Models\Branch;

return [
    // subject => [ 'ability' => gate ability, 'columns' => [header => closure], 'query' => closure ]
    'branches' => [
        'ability' => 'branch.viewAny',
        'columns' => [
            'Nama' => fn (App\Models\Branch $b) => $b->name,
            'Alamat' => fn (App\Models\Branch $b) => $b->address,
            'Latitude' => fn (App\Models\Branch $b) => $b->latitude,
            'Longitude' => fn (App\Models\Branch $b) => $b->longitude,
            'Radius (m)' => fn (App\Models\Branch $b) => $b->radius_m,
            'Aktif' => fn (App\Models\Branch $b) => $b->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => App\Models\Branch::query(),
    ],
    'users' => [
        'ability' => 'user.viewAny',
        'columns' => [
            'Nama' => fn (App\Models\User $u) => $u->name,
            'Email' => fn (App\Models\User $u) => $u->email,
            'Peran' => fn (App\Models\User $u) => $u->roleLabel(),
            'Divisi' => fn (App\Models\User $u) => $u->division,
            'Cabang' => fn (App\Models\User $u) => $u->branch?->name,
            'Leader' => fn (App\Models\User $u) => $u->is_leader ? 'Ya' : 'Tidak',
            'Aktif' => fn (App\Models\User $u) => $u->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => App\Models\User::query()
            ->with('branch')
            ->when(auth()->user()?->role === 'manager', fn ($q) => $q->where('role', 'staf')),
    ],
    'items' => [
        'ability' => 'item.viewAny',
        'columns' => [
            'Nama' => fn (App\Models\Item $i) => $i->name,
            'Satuan' => fn (App\Models\Item $i) => $i->unit->label(),
            'Qty Kemas' => fn (App\Models\Item $i) => $i->package_qty,
            'Harga Kemas' => fn (App\Models\Item $i) => $i->package_price,
            'Harga Satuan' => fn (App\Models\Item $i) => $i->unit_price,
            'Stok Minimal' => fn (App\Models\Item $i) => $i->min_stock,
            'Aktif' => fn (App\Models\Item $i) => $i->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => App\Models\Item::query(),
    ],
];