<?php

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Item;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;

return [
    'attendances' => [
        'ability' => 'attendance.report',
        'columns' => [
            'Tanggal' => fn (Attendance $a) => $a->work_date->format('Y-m-d'),
            'Nama' => fn (Attendance $a) => $a->user->name,
            'Role' => fn (Attendance $a) => $a->user->roleLabel(),
            'Cabang' => fn (Attendance $a) => $a->branch->name,
            'Shift' => fn (Attendance $a) => $a->shiftSchedule?->shift?->name ?? '-',
            'Check-in' => fn (Attendance $a) => $a->check_in_at?->format('Y-m-d H:i:s') ?? '-',
            'Check-out' => fn (Attendance $a) => $a->check_out_at?->format('Y-m-d H:i:s') ?? '-',
            'Jarak Masuk' => fn (Attendance $a) => $a->check_in_distance_m,
            'Status' => fn (Attendance $a) => ucfirst($a->status),
            'Auto Checkout' => fn (Attendance $a) => $a->is_auto_checkout ? 'Ya' : 'Tidak',
        ],
        'query' => fn () => Attendance::query()
            ->with(['user', 'branch', 'shiftSchedule.shift'])
            ->when(request('status'), fn ($query, $status) => $query->where('status', $status))
            ->when(request('branch_id'), fn ($query, $branchId) => $query->where('branch_id', $branchId))
            ->when(request('from'), fn ($query, $from) => $query->whereDate('work_date', '>=', $from))
            ->when(request('to'), fn ($query, $to) => $query->whereDate('work_date', '<=', $to))
            ->orderByDesc('work_date'),
    ],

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
