<?php

namespace App\Jobs;

use App\Models\Attendance;
use App\Models\ShiftSchedule;
use App\Services\LeaveBalanceService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class MarkAbsentAttendance implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public ?CarbonInterface $date = null) {}

    public function handle(?LeaveBalanceService $balances = null): void
    {
        $balances ??= app(LeaveBalanceService::class);
        $date = $this->date ?? CarbonImmutable::today(config('app.timezone'));

        $this->closeOverdueAttendances($date, $balances);

        ShiftSchedule::query()
            ->whereDate('work_date', $date->toDateString())
            ->whereDoesntHave('attendance')
            ->each(function (ShiftSchedule $schedule) use ($date, $balances): void {
                DB::transaction(function () use ($schedule, $date, $balances): void {
                    $attendance = Attendance::firstOrCreate(
                        [
                            'user_id' => $schedule->user_id,
                            'work_date' => $date->toDateString(),
                        ],
                        [
                            'branch_id' => $schedule->branch_id,
                            'shift_schedule_id' => $schedule->id,
                            'status' => 'alpha',
                            'check_out_reason' => 'alpha by system',
                        ],
                    );

                    if ($attendance->wasRecentlyCreated) {
                        $balances->syncAttendanceUsage($attendance, 1);
                    }
                });
            });
    }

    /**
     * Presensi yang tidak di-checkout melewati batas hari dicatat alpha dan ditutup,
     * sehingga tidak lagi menghalangi presensi berikutnya.
     */
    private function closeOverdueAttendances(CarbonInterface $today, LeaveBalanceService $balances): void
    {
        $batasHari = max(1, (int) setting('checkout_max_days', 7));

        Attendance::query()
            ->with('shiftSchedule.shift')
            ->whereNotNull('check_in_at')
            ->whereNull('check_out_at')
            ->get()
            ->each(function (Attendance $attendance) use ($today, $batasHari, $balances): void {
                if ($attendance->work_date->copy()->addDays($batasHari)->gte($today->startOfDay())) {
                    return;
                }

                DB::transaction(function () use ($attendance, $balances): void {
                    $shift = $attendance->shiftSchedule?->shift;

                    $attendance->update([
                        'check_out_at' => $shift === null ? $attendance->check_in_at : CarbonImmutable::parse(
                            $attendance->work_date->toDateString().' '.$shift->end_time,
                            config('app.timezone'),
                        ),
                        'status' => 'alpha',
                        'check_out_reason' => 'alpha otomatis (tidak checkout)',
                    ]);

                    $balances->syncAttendanceUsage($attendance, 1);
                });
            });
    }
}
