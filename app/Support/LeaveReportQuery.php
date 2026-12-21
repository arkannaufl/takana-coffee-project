<?php

namespace App\Support;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class LeaveReportQuery
{
    public static function build(Request $request): Builder
    {
        return Attendance::query()
            ->with(['user', 'branch', 'leaveRequest.attachment', 'checkInAttachment'])
            ->when($request->filled('from'), fn (Builder $query) => $query->whereDate('work_date', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn (Builder $query) => $query->whereDate('work_date', '<=', $request->string('to')->toString()))
            ->when($request->filled('branch_id'), fn (Builder $query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('user_id'), fn (Builder $query) => $query->where('user_id', $request->integer('user_id')))
            ->orderByDesc('work_date')
            ->orderBy('user_id');
    }

    /**
     * Kolom yang dipakai bersama oleh tabel UI dan export XLSX.
     *
     * @return array<string, callable(Attendance): string>
     */
    public static function columns(): array
    {
        return [
            'Tanggal' => fn (Attendance $attendance) => $attendance->work_date->format('Y-m-d'),
            'Nama' => fn (Attendance $attendance) => $attendance->user->name,
            'Cabang' => fn (Attendance $attendance) => $attendance->branch?->name ?? '-',
            'Jenis' => fn (Attendance $attendance) => self::jenis($attendance),
            'Status' => fn (Attendance $attendance) => ucfirst($attendance->status),
            'Alasan' => fn (Attendance $attendance) => self::alasan($attendance),
            'Check-in' => fn (Attendance $attendance) => $attendance->check_in_at?->format('Y-m-d H:i:s') ?? '-',
            'Check-out' => fn (Attendance $attendance) => $attendance->check_out_at?->format('Y-m-d H:i:s') ?? '-',
            'Lampiran' => fn (Attendance $attendance) => self::lampiran($attendance),
        ];
    }

    public static function jenis(Attendance $attendance): string
    {
        return $attendance->leave_request_id !== null ? 'Cuti/Izin/Sakit' : 'Presensi';
    }

    public static function alasan(Attendance $attendance): string
    {
        return $attendance->leaveRequest?->reason
            ?? $attendance->check_in_reason
            ?? $attendance->check_out_reason
            ?? '-';
    }

    public static function lampiran(Attendance $attendance): string
    {
        $attachment = $attendance->leaveRequest?->attachment ?? $attendance->checkInAttachment;

        return $attachment?->url() ?? '-';
    }
}
