<?php

namespace App\Http\Controllers\Attendance;

use App\Enums\AttachmentKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\AttendanceCorrectionRequest;
use App\Http\Requests\Staff\AttendanceCheckInRequest;
use App\Http\Requests\Staff\AttendanceCheckOutRequest;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Services\AttachmentService;
use App\Services\LeaveBalanceService;
use App\Support\AttendanceReportQuery;
use App\Support\PerPage;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function report(Request $request): View
    {
        Gate::authorize('attendance.report');
        $attendances = AttendanceReportQuery::build($request)->paginate(PerPage::resolve())->withQueryString();
        $summary = AttendanceReportQuery::summary($request);
        $branches = Branch::query()->orderBy('name')->get();

        return view('attendance.report', compact('attendances', 'summary', 'branches'));
    }

    public function correct(AttendanceCorrectionRequest $request, Attendance $attendance, LeaveBalanceService $balances): RedirectResponse
    {
        Gate::authorize('attendance.correct', $attendance);

        DB::transaction(function () use ($request, $attendance, $balances): void {
            $locked = Attendance::query()->whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            $status = (string) $request->input('status');

            $locked->update([
                'status' => $status,
                'check_in_reason' => $request->input('check_in_reason'),
                'check_out_reason' => $request->input('check_out_reason'),
            ]);

            $balances->syncAttendanceUsage($locked, $this->targetBalanceDays($locked, $status));
        });

        return redirect()->route('attendance.report')->with('status', 'Presensi berhasil dikoreksi.');
    }

    private function targetBalanceDays(Attendance $attendance, string $status): int
    {
        return match ($status) {
            'alpha' => 1,
            'hadir', 'terlambat', 'pulang_cepat' => 0,
            default => (int) $attendance->balance_days,
        };
    }

    public function index(): View
    {
        Gate::authorize('attendance.checkIn');

        return view('attendance.index', $this->panelData(auth()->user()));
    }

    public function checkInForm(): View
    {
        Gate::authorize('attendance.checkIn');
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();

        return view('attendance.check-in', array_merge($this->panelData(auth()->user()), compact('branches')));
    }

    public function checkOutForm(): View
    {
        Gate::authorize('attendance.checkIn');

        return view('attendance.check-out', $this->panelData(auth()->user()));
    }

    /**
     * Data yang dibutuhkan panel presensi demo: shift hari ini, presensi hari ini,
     * jam buka check-in, dan status terlambat saat halaman dibuka.
     *
     * @return array<string, mixed>
     */
    private function panelData(User $user): array
    {
        $zone = config('app.timezone');
        $now = CarbonImmutable::now($zone);

        $schedule = ShiftSchedule::query()
            ->with(['shift', 'branch'])
            ->where('user_id', $user->id)
            ->whereDate('work_date', $now->toDateString())
            ->first();

        $attendance = Attendance::query()
            ->with(['branch', 'shiftSchedule.shift'])
            ->where('user_id', $user->id)
            ->whereDate('work_date', $now->toDateString())
            ->first();

        $branch = $schedule?->branch ?? $attendance?->branch ?? $user->branch;

        $startsAt = $schedule === null
            ? null
            : CarbonImmutable::parse($schedule->work_date->toDateString().' '.$schedule->shift->start_time, $zone);

        $opensAt = $startsAt?->subMinutes((int) setting('attendance_checkin_open_minutes', 30));
        $lateThreshold = $startsAt?->addMinutes((int) setting('late_tolerance_minutes', 5));

        return [
            'schedule' => $schedule,
            'attendance' => $attendance,
            'branch' => $branch,
            'startsAt' => $startsAt,
            'opensAt' => $opensAt,
            'windowOpen' => $opensAt !== null && $now->greaterThanOrEqualTo($opensAt),
            'isLate' => $lateThreshold !== null && $now->greaterThan($lateThreshold),
        ];
    }

    public function checkOut(AttendanceCheckOutRequest $request, AttachmentService $attachments): RedirectResponse
    {
        Gate::authorize('attendance.checkIn');
        $attendance = Attendance::query()->with(['branch', 'shiftSchedule.shift'])->where('user_id', $request->user()->id)->whereNull('check_out_at')->latest('work_date')->first();

        abort_if($attendance === null, 404);
        Gate::authorize('attendance.checkOut', $attendance);
        abort_if($attendance->check_out_at !== null, 403, 'Presensi sudah checkout.');

        $distance = $attendance->branch->distanceTo((float) $request->input('latitude'), (float) $request->input('longitude'));
        if ($distance > $attendance->branch->radius_m) {
            return back()->withErrors(['latitude' => sprintf('Anda berada di luar radius cabang. Jarak Anda %.2f meter.', $distance)])->withInput();
        }

        $now = CarbonImmutable::now(config('app.timezone'));
        $start = CarbonImmutable::parse($attendance->work_date->toDateString().' '.$attendance->shiftSchedule->shift->start_time, config('app.timezone'));
        $end = CarbonImmutable::parse($attendance->work_date->toDateString().' '.$attendance->shiftSchedule->shift->end_time, config('app.timezone'));
        if ($attendance->shiftSchedule->shift->crosses_midnight || (! $attendance->shiftSchedule->shift->crosses_midnight && $end->lt($start))) {
            $end = $end->addDay();
        }
        $graceMinutes = (int) setting('auto_checkout_grace_minutes', 30);
        $normalWindowEnds = $end->addMinutes($graceMinutes);
        if (($now->lt($end) || $now->gt($normalWindowEnds)) && strlen((string) $request->input('reason')) < 10) {
            return back()->withErrors(['reason' => 'Alasan checkout di luar jendela normal wajib minimal 10 karakter.'])->withInput();
        }

        DB::transaction(function () use ($request, $attachments, $attendance, $distance, $now, $end): void {
            $attachment = $attachments->store($request->file('selfie'), $attendance, AttachmentKind::Selfie, $request->user(), 800);
            $attendance->update([
                'check_out_at' => $now,
                'check_out_distance_m' => $distance,
                'check_out_attachment_id' => $attachment->id,
                'check_out_reason' => $request->input('reason'),
                'status' => $attendance->status === 'hadir' && $now->lt($end) ? 'pulang_cepat' : $attendance->status,
            ]);
        });

        return redirect()->route('attendance.index')->with('status', 'Check-out berhasil.');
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
