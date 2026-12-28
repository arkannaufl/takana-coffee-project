<?php

namespace App\Http\Controllers\Leave;

use App\Enums\LeaveType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\LeaveDecisionRequest;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\ShiftSchedule;
use App\Services\LeaveBalanceService;
use App\Support\PerPage;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaveApprovalController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('leave.decideAny');

        $leaveRequests = LeaveRequest::query()
            ->with(['user.branch', 'attachment'])
            ->where('status', 'menunggu')
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->when($request->filled('branch_id'), fn ($query) => $query->whereHas('user', fn ($q) => $q->where('branch_id', $request->integer('branch_id'))))
            ->orderBy('start_date')
            ->paginate(PerPage::resolve())->withQueryString();

        return view('leaves.approvals', [
            'leaveRequests' => $leaveRequests,
            'branches' => Branch::query()->orderBy('name')->get(),
        ]);
    }

    public function show(LeaveRequest $leaveRequest, LeaveBalanceService $balances): View
    {
        Gate::authorize('leave.view', $leaveRequest);
        $leaveRequest->load(['user', 'decider', 'attachment']);
        $balance = $balances->forUser($leaveRequest->user, $leaveRequest->start_date->year);
        $consumes = $this->consumesBalance($leaveRequest);

        return view('leaves.show', [
            'leaveRequest' => $leaveRequest,
            'balanceBefore' => $balance->used_days,
            'balanceAfter' => $balance->used_days + ($consumes ? $leaveRequest->days_count : 0),
        ]);
    }

    public function decide(LeaveDecisionRequest $request, LeaveRequest $leaveRequest, LeaveBalanceService $balances): RedirectResponse
    {
        $decision = $request->validated();

        DB::transaction(function () use ($request, $leaveRequest, $decision, $balances): void {
            $lockedLeave = LeaveRequest::query()->whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();
            abort_if($lockedLeave->status->value !== 'menunggu', 422, 'Pengajuan sudah diputuskan.');

            $lockedBalance = $balances->forUser($lockedLeave->user, $lockedLeave->start_date->year);
            $lockedBalance = $lockedBalance->newQuery()->whereKey($lockedBalance->id)->lockForUpdate()->firstOrFail();

            $shouldConsume = $decision['decision'] === 'disetujui' && $this->consumesBalance($lockedLeave);
            $wasBeyondBalance = $balances->isBeyondBalance($lockedBalance, $lockedLeave->days_count);

            if ($decision['decision'] === 'disetujui') {
                $this->syncAttendance($lockedLeave, $balances, $shouldConsume ? 1 : 0);
            }

            $lockedLeave->update([
                'status' => $decision['decision'],
                'is_beyond_balance' => $decision['decision'] === 'disetujui' && $wasBeyondBalance,
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'decision_note' => $decision['decision_note'] ?? null,
            ]);
        });

        return redirect()->route('leaves.show', $leaveRequest)->with('status', 'Keputusan pengajuan berhasil disimpan.');
    }

    /** Cuti selalu memotong kuota; izin berbukti memotong kuota hanya bila setting dimatikan. */
    private function consumesBalance(LeaveRequest $leaveRequest): bool
    {
        if ($leaveRequest->type === LeaveType::Cuti) {
            return true;
        }

        return ! ($leaveRequest->attachment !== null
            && setting('izin_with_attachment_exempts_quota', true));
    }

    private function syncAttendance(LeaveRequest $leaveRequest, LeaveBalanceService $balances, int $balanceDays): void
    {
        $cursor = CarbonImmutable::parse($leaveRequest->start_date->toDateString());
        $end = CarbonImmutable::parse($leaveRequest->end_date->toDateString());

        while ($cursor->lte($end)) {
            $workDate = $cursor->toDateString();
            $schedule = ShiftSchedule::query()
                ->where('user_id', $leaveRequest->user_id)
                ->whereDate('work_date', $workDate)
                ->first();

            $attendance = Attendance::query()
                ->where('user_id', $leaveRequest->user_id)
                ->whereDate('work_date', $workDate)
                ->lockForUpdate()
                ->first();

            if ($attendance !== null && $this->hasManualPresence($attendance)) {
                throw ValidationException::withMessages([
                    'decision' => 'Presensi manual pada '.$cursor->format('d/m/Y').' menghalangi persetujuan pengajuan.',
                ]);
            }

            if ($attendance === null) {
                $attendance = Attendance::create([
                    'user_id' => $leaveRequest->user_id,
                    'branch_id' => $this->resolveBranchId($leaveRequest, $schedule),
                    'shift_schedule_id' => $schedule?->id,
                    'leave_request_id' => $leaveRequest->id,
                    'work_date' => $workDate,
                    'status' => $leaveRequest->type->value,
                ]);
            } else {
                $attendance->update([
                    'leave_request_id' => $leaveRequest->id,
                    'status' => $leaveRequest->type->value,
                    'shift_schedule_id' => $attendance->shift_schedule_id ?? $schedule?->id,
                ]);
            }

            $balances->syncAttendanceUsage($attendance, $balanceDays);

            $cursor = $cursor->addDay();
        }
    }

    private function hasManualPresence(Attendance $attendance): bool
    {
        return $attendance->leave_request_id === null
            && ($attendance->check_in_at !== null
                || in_array($attendance->status, ['hadir', 'terlambat', 'pulang_cepat'], true));
    }

    private function resolveBranchId(LeaveRequest $leaveRequest, ?ShiftSchedule $schedule): int
    {
        $branchId = $schedule?->branch_id ?? $leaveRequest->user->branch_id ?? Branch::query()->orderBy('id')->value('id');

        if ($branchId === null) {
            throw ValidationException::withMessages([
                'decision' => 'Cabang pengguna belum ditetapkan sehingga presensi cuti tidak dapat dibuat.',
            ]);
        }

        return (int) $branchId;
    }
}
