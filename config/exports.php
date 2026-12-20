<?php

use App\Models\Branch;

return [
    // subject => [ 'ability' => gate ability, 'columns' => [header => closure], 'query' => closure ]
    'branches' => [
        'ability' => 'branch.viewAny',
        'columns' => [
            'Nama' => fn (Branch $b) => $b->name,
            'Alamat' => fn (Branch $b) => $b->address,
            'Latitude' => fn (Branch $b) => $b->latitude,
            'Longitude' => fn (Branch $b) => $b->longitude,
            'Radius' => fn (Branch $b) => $b->radius_m,
            'Aktif' => fn (Branch $b) => $b->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => Branch::query(),
    ],
];
