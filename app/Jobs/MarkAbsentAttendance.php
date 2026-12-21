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
                            'is_auto_checkout' => false,
                            'check_out_reason' => 'alpha by system',
                        ],
                    );

                    if ($attendance->wasRecentlyCreated) {
                        $balances->syncAttendanceUsage($attendance, 1);
                    }
                });
            });
    }
}
