<?php

use App\Models\Branch;
use App\Models\Item;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;

return [
    // Export shift data
    'shifts' => [
        'ability' => 'shift.viewAny',
        'columns' => [
            'Nama' => fn (Shift $s) => $s->name,
            'Jam Mulai' => fn (Shift $s) => substr($s->start_time, 0, 5),
            'Jam Selesai' => fn (Shift $s) => substr($s->end_time, 0, 5),
            'Lewat Tengah Malam' => fn (Shift $s) => $s->crosses_midnight ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => Shift::query()->orderBy('name'),
    ],

    // Export schedule data
    'schedules' => [
        'ability' => 'schedule.viewAny',
        'columns' => [
            'Tanggal' => fn (ShiftSchedule $ss) => $ss->work_date->format('Y-m-d'),
            'Nama' => fn (ShiftSchedule $ss) => $ss->user->name,
            'Cabang' => fn (ShiftSchedule $ss) => optional($ss->branch)->name ?? '-',
            'Shift' => fn (ShiftSchedule $ss) => $ss->shift->name,
            'Jam Mulai' => fn (ShiftSchedule $ss) => substr($ss->shift->start_time, 0, 5),
            'Jam Selesai' => fn (ShiftSchedule $ss) => substr($ss->shift->end_time, 0, 5),
        ],
        'query' => fn () => ShiftSchedule::with(['user', 'branch', 'shift'])
            ->when(auth()->user()?->role === 'manager', fn ($query) => $query->where('branch_id', auth()->user()->branch_id))
            ->orderBy('work_date'),
    ],

    // Export branch data (original)
    'branches' => [
        'ability' => 'branch.viewAny',
        'columns' => [
            'Nama' => fn (Branch $b) => $b->name,
            'Alamat' => fn (Branch $b) => $b->address,
            'Latitude' => fn (Branch $b) => $b->latitude,
            'Longitude' => fn (Branch $b) => $b->longitude,
            'Radius (m)' => fn (Branch $b) => $b->radius_m,
            'Aktif' => fn (Branch $b) => $b->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => Branch::query(),
    ],

    // Export users (original)
    'users' => [
        'ability' => 'user.viewAny',
        'columns' => [
            'Nama' => fn (User $u) => $u->name,
            'Email' => fn (User $u) => $u->email,
            'Peran' => fn (User $u) => $u->roleLabel(),
            'Divisi' => fn (User $u) => $u->division,
            'Cabang' => fn (User $u) => $u->branch?->name,
            'Leader' => fn (User $u) => $u->is_leader ? 'Ya' : 'Tidak',
            'Aktif' => fn (User $u) => $u->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => User::query()
            ->with('branch')
            ->when(auth()->user()?->role === 'manager', fn ($q) => $q->where('role', 'staf')),
    ],

    // Export items (original)
    'items' => [
        'ability' => 'item.viewAny',
        'columns' => [
            'Nama' => fn (Item $i) => $i->name,
            'Satuan' => fn (Item $i) => $i->unit->label(),
            'Qty Kemas' => fn (Item $i) => $i->package_qty,
            'Harga Kemas' => fn (Item $i) => $i->package_price,
            'Harga Satuan' => fn (Item $i) => $i->unit_price,
            'Stok Minimal' => fn (Item $i) => $i->min_stock,
            'Aktif' => fn (Item $i) => $i->is_active ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => Item::query(),
    ],
];
