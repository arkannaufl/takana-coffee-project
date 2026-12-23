<?php

namespace App\Support;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AttendanceReportQuery
{
    public static function build(Request $request): Builder
    {
        return Attendance::query()
            ->with(['user', 'branch', 'shiftSchedule.shift'])
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('branch_id'), fn (Builder $query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('from'), fn (Builder $query) => $query->whereDate('work_date', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn (Builder $query) => $query->whereDate('work_date', '<=', $request->string('to')->toString()))
            ->orderByDesc('work_date');
    }

    /**
     * Jumlah baris per status untuk filter yang sedang aktif.
     * Dipakai kartu ringkasan di halaman rekap; angka harus sama dengan
     * baris yang lolos filter yang sama.
     *
     * @return array{total: int, hadir: int, terlambat: int, izin: int, alpha: int}
     */
    public static function summary(Request $request): array
    {
        $counts = self::build($request)
            ->reorder()
            ->toBase()
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status')
            ->all();

        $izin = (int) ($counts['cuti'] ?? 0) + (int) ($counts['izin'] ?? 0) + (int) ($counts['sakit'] ?? 0);

        return [
            'total' => array_sum($counts),
            'hadir' => (int) ($counts['hadir'] ?? 0),
            'terlambat' => (int) ($counts['terlambat'] ?? 0),
            'izin' => $izin,
            'alpha' => (int) ($counts['alpha'] ?? 0),
        ];
    }
}
