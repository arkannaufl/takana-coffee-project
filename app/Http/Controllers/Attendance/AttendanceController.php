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
            default => (int) $attendance->quota_days_used,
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

        return view('attendance.check-in', $this->panelData(auth()->user()));
    }

    public function checkOutForm(): View
    {
        Gate::authorize('attendance.checkIn');

        $data = $this->panelData(auth()->user());
        $terbuka = $data['openAttendance'];

        return view('attendance.check-out', array_merge($data, [
            'schedule' => $terbuka?->shiftSchedule,
            'attendance' => $terbuka,
            'branch' => $terbuka?->branch,
        ]));
    }

    /** Presensi terbuka: sudah check-in, belum check-out, dari tanggal mana pun. */
    private function openAttendance(User $user): ?Attendance
    {
        return Attendance::query()
            ->with(['branch', 'shiftSchedule.shift'])
            ->where('user_id', $user->id)
            ->whereNotNull('check_in_at')
            ->whereNull('check_out_at')
            ->latest('work_date')
            ->first();
    }

    /**
     * Data panel presensi staf: shift hari ini, presensi hari ini, presensi yang
     * belum di-checkout, jam buka check-in, dan status terlambat saat halaman dibuka.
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

        $openAttendance = $this->openAttendance($user);

        $branch = $schedule?->branch ?? $attendance?->branch ?? $user->branch;

        // Tidak ada check-in lebih awal: jendela dibuka tepat saat shift mulai.
        $startsAt = $schedule === null
            ? null
            : CarbonImmutable::parse($schedule->work_date->toDateString().' '.$schedule->shift->start_time, $zone);

        $lateLimitAt = $startsAt?->addMinutes((int) setting('checkin_late_limit_minutes', 30));

        return [
            'schedule' => $schedule,
            'attendance' => $attendance,
            'openAttendance' => $openAttendance,
            'branch' => $branch,
            'startsAt' => $startsAt,
            'opensAt' => $startsAt,
            'lateLimitAt' => $lateLimitAt,
            'windowOpen' => $startsAt !== null && $now->greaterThanOrEqualTo($startsAt),
            'isLate' => $startsAt !== null && $now->greaterThan($startsAt),
        ];
    }

    public function checkOut(AttendanceCheckOutRequest $request, AttachmentService $attachments): RedirectResponse
    {
        Gate::authorize('attendance.checkIn');

        $attendance = $this->openAttendance($request->user());
        abort_if($attendance === null, 404, 'Tidak ada presensi yang perlu di-checkout.');
        Gate::authorize('attendance.checkOut', $attendance);

        $shift = $attendance->shiftSchedule?->shift;
        abort_if($shift === null, 422, 'Presensi tidak punya jadwal shift.');

        $distance = $attendance->branch->distanceTo((float) $request->input('latitude'), (float) $request->input('longitude'));
        if ($distance > $attendance->branch->radius_m) {
            return back()->withErrors(['latitude' => sprintf('Anda berada di luar radius cabang. Jarak Anda %.2f meter.', $distance)])->withInput();
        }

        $timezone = config('app.timezone');
        $now = CarbonImmutable::now($timezone);

        $batasHari = (int) setting('checkout_max_days', 7);
        if ($attendance->work_date->copy()->addDays($batasHari)->lt($now->startOfDay())) {
            return back()->withErrors(['reason' => 'Presensi ini melewati batas checkout '.$batasHari.' hari sehingga tidak dapat di-checkout.'])->withInput();
        }

        $start = CarbonImmutable::parse($attendance->work_date->toDateString().' '.$shift->start_time, $timezone);
        $end = CarbonImmutable::parse($attendance->work_date->toDateString().' '.$shift->end_time, $timezone);
        if ($shift->crosses_midnight || (! $shift->crosses_midnight && $end->lt($start))) {
            $end = $end->addDay();
        }

        $graceMinutes = (int) setting('checkout_reason_grace_minutes', 30);
        $batasAlasan = $end->addMinutes($graceMinutes);
        if ($now->gt($batasAlasan) && strlen((string) $request->input('reason')) < 10) {
            return back()->withErrors(['reason' => 'Check-out melewati '.$batasAlasan->format('H:i').' sehingga alasan wajib diisi minimal 10 karakter.'])->withInput();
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

    public function checkIn(AttendanceCheckInRequest $request, AttachmentService $attachments, ?LeaveBalanceService $balances = null): RedirectResponse
    {
        Gate::authorize('attendance.checkIn');

        $balances ??= app(LeaveBalanceService::class);
        $user = $request->user();
        $schedule = ShiftSchedule::query()->with(['shift', 'branch'])->where('user_id', $user->id)->whereDate('work_date', $request->date('work_date'))->firstOrFail();
        $branch = $schedule->branch;

        if ($branch === null) {
            return back()->withErrors(['work_date' => 'Jadwal belum punya cabang. Hubungi manager operasional.'])->withInput();
        }

        $terbuka = $this->openAttendance($user);
        if ($terbuka !== null) {
            return back()->withErrors(['work_date' => 'Presensi tanggal '.$terbuka->work_date->format('d/m/Y').' belum di-checkout. Lakukan checkout dulu sebelum check-in.'])->withInput();
        }

        $distance = $branch->distanceTo((float) $request->input('latitude'), (float) $request->input('longitude'));
        if ($distance > $branch->radius_m) {
            return back()->withErrors(['latitude' => sprintf('Anda berada di luar radius cabang. Jarak Anda %.2f meter.', $distance)])->withInput();
        }

        if (Attendance::where('user_id', $user->id)->whereDate('work_date', $request->date('work_date'))->exists()) {
            return back()->withErrors(['work_date' => 'Anda sudah melakukan presensi pada tanggal tersebut.'])->withInput();
        }

        $timezone = config('app.timezone');
        $now = CarbonImmutable::now($timezone);
        $start = CarbonImmutable::parse($request->date('work_date')->toDateString().' '.$schedule->shift->start_time, $timezone);

        if ($now->lt($start)) {
            return back()->withErrors(['work_date' => 'Check-in belum bisa dilakukan. Shift dimulai pukul '.$start->format('H:i').'.'])->withInput();
        }

        $lateMinutes = max(0, $start->diffInMinutes($now, false));
        $batasTelat = (int) setting('checkin_late_limit_minutes', 30);

        if ($lateMinutes > $batasTelat) {
            DB::transaction(function () use ($user, $schedule, $branch, $request, $lateMinutes, $balances): void {
                $alpha = Attendance::create([
                    'user_id' => $user->id,
                    'branch_id' => $branch->id,
                    'shift_schedule_id' => $schedule->id,
                    'work_date' => $request->date('work_date'),
                    'status' => 'alpha',
                    'late_minutes' => $lateMinutes,
                    'early_minutes' => 0,
                    'check_out_reason' => 'alpha otomatis (melewati batas check-in)',
                ]);

                $balances->syncAttendanceUsage($alpha, 1);
            });

            return back()->withErrors(['work_date' => 'Check-in ditolak: melewati batas '.$batasTelat.' menit dari jam mulai shift. Hari ini dicatat alpha.'])->withInput();
        }

        if ($lateMinutes > 0 && strlen((string) $request->input('check_in_reason')) < 10) {
            return back()->withErrors(['check_in_reason' => 'Check-in setelah jam mulai shift wajib menyertakan alasan minimal 10 karakter.'])->withInput();
        }

        DB::transaction(function () use ($request, $attachments, $user, $schedule, $branch, $distance, $now, $lateMinutes): void {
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
                'status' => $lateMinutes > 0 ? 'terlambat' : 'hadir',
                'late_minutes' => $lateMinutes,
                'early_minutes' => 0,
            ]);
            $attachment = $attachments->store($request->file('selfie'), $attendance, AttachmentKind::Selfie, $user, 800);
            $attendance->updateQuietly(['check_in_attachment_id' => $attachment->id]);
        });

        return redirect()->route('attendance.index')->with('status', 'Check-in berhasil.');
    }
}
