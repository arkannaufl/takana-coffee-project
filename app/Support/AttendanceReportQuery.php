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
}
