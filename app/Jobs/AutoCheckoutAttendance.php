<?php

namespace App\Jobs;

use App\Models\Attendance;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AutoCheckoutAttendance implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public ?CarbonInterface $now = null) {}

    public function handle(): void
    {
        $now = $this->now ?? CarbonImmutable::now(config('app.timezone'));

        Attendance::query()
            ->with(['shiftSchedule.shift'])
            ->whereNull('check_out_at')
            ->whereNotNull('check_in_at')
            ->each(function (Attendance $attendance) use ($now): void {
                $shift = $attendance->shiftSchedule?->shift;
                if (! $shift) {
                    return;
                }

                $end = CarbonImmutable::parse($attendance->work_date->toDateString().' '.$shift->end_time, config('app.timezone'));
                if ($shift->crosses_midnight) {
                    $end = $end->addDay();
                }
                $graceEnd = $end->addMinutes((int) setting('auto_checkout_grace_minutes', 30));
                if ($now->lt($graceEnd)) {
                    return;
                }

                $attendance->update([
                    'check_out_at' => $end,
                    'is_auto_checkout' => true,
                    'check_out_reason' => 'autocheckout by system',
                ]);
            });
    }
}
