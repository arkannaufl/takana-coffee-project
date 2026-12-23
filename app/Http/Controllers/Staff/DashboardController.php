<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\ShiftSchedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $schedule = ShiftSchedule::query()
            ->with(['shift', 'branch'])
            ->where('user_id', $user->id)
            ->whereDate('work_date', today())
            ->first();

        $attendance = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('work_date', today())
            ->first();

        $balance = LeaveBalance::query()
            ->where('user_id', $user->id)
            ->where('year', (int) today()->year)
            ->first();

        $pendingLeave = LeaveRequest::query()
            ->where('user_id', $user->id)
            ->where('status', 'menunggu')
            ->latest()
            ->first();

        return view('dashboards.staff', [
            'schedule' => $schedule,
            'attendance' => $attendance,
            'remainingDays' => $balance?->remainingDays(),
            'quotaDays' => $balance?->quota_days,
            'pendingLeave' => $pendingLeave,
            'greeting' => $this->greeting(),
        ]);
    }

    private function greeting(): string
    {
        return match (true) {
            now()->hour < 11 => 'Selamat pagi',
            now()->hour < 15 => 'Selamat siang',
            now()->hour < 19 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
