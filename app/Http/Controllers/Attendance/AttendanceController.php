<?php

namespace App\Http\Controllers\Attendance;

use App\Enums\AttachmentKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\AttendanceCheckInRequest;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\ShiftSchedule;
use App\Services\AttachmentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(): View
    {
        Gate::authorize('attendance.checkIn');
        $attendance = Attendance::query()->with(['branch', 'shiftSchedule.shift'])->where('user_id', auth()->id())->latest('work_date')->first();

        return view('attendance.index', compact('attendance'));
    }

    public function checkInForm(): View
    {
        Gate::authorize('attendance.checkIn');
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();

        return view('attendance.check-in', compact('branches'));
    }

    public function checkIn(AttendanceCheckInRequest $request, AttachmentService $attachments): RedirectResponse
    {
        Gate::authorize('attendance.checkIn');
        $user = $request->user();
        $schedule = ShiftSchedule::query()->with(['shift', 'branch'])->where('user_id', $user->id)->whereDate('work_date', $request->date('work_date'))->firstOrFail();
        $branch = $user->role === 'manager'
            ? Branch::query()->whereKey($request->integer('branch_id'))->where('is_active', true)->firstOrFail()
            : $schedule->branch;
        $distance = $branch->distanceTo((float) $request->input('latitude'), (float) $request->input('longitude'));

        if ($distance > $branch->radius_m) {
            return back()->withErrors(['latitude' => sprintf('Anda berada di luar radius cabang. Jarak Anda %.2f meter.', $distance)])->withInput();
        }

        if (Attendance::where('user_id', $user->id)->whereDate('work_date', $request->date('work_date'))->exists()) {
            return back()->withErrors(['work_date' => 'Anda sudah melakukan presensi pada tanggal tersebut.'])->withInput();
        }

        $now = CarbonImmutable::now(config('app.timezone'));
        $start = CarbonImmutable::parse($request->date('work_date')->toDateString().' '.$schedule->shift->start_time, config('app.timezone'));
        $open = $start->subMinutes((int) setting('attendance_checkin_open_minutes', 30));
        if ($now->lt($open)) {
            return back()->withErrors(['work_date' => 'Jendela check-in belum dibuka.'])->withInput();
        }

        $lateMinutes = max(0, $start->diffInMinutes($now, false));
        $earlyMinutes = max(0, $now->diffInMinutes($start, false));
        if (($lateMinutes > (int) setting('late_tolerance_minutes', 5) || $earlyMinutes > (int) setting('early_tolerance_minutes', 5)) && strlen((string) $request->input('check_in_reason')) < 10) {
            return back()->withErrors(['check_in_reason' => 'Alasan telat atau datang lebih awal wajib minimal 10 karakter.'])->withInput();
        }

        DB::transaction(function () use ($request, $attachments, $user, $schedule, $branch, $distance, $now, $lateMinutes, $earlyMinutes): void {
            $attendance = Attendance::create([
                'user_id' => $user->id,
                'branch_id' => $branch->id,
                'shift_schedule_id' => $schedule->id,
                'work_date' => $request->date('work_date'),
                'check_in_at' => $now,
                'check_in_lat' => $request->input('latitude'),
                'check_in_lng' => $request->input('longitude'),
                'check_in_distance_m' => $distance,
                'check_in_reason' => $request->input('check_in_reason'),
                'status' => $lateMinutes > (int) setting('late_tolerance_minutes', 5) ? 'terlambat' : 'hadir',
                'late_minutes' => $lateMinutes,
                'early_minutes' => $earlyMinutes,
            ]);
            $attachment = $attachments->store($request->file('selfie'), $attendance, AttachmentKind::Selfie, $user, 800);
            $attendance->updateQuietly(['check_in_attachment_id' => $attachment->id]);
        });

        return redirect()->route('attendance.index')->with('status', 'Check-in berhasil.');
    }
}
