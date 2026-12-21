<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\LeaveDecisionRequest;
use App\Models\LeaveRequest;
use App\Services\LeaveBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveApprovalController extends Controller
{
    public function show(LeaveRequest $leaveRequest, LeaveBalanceService $balances): View
    {
        Gate::authorize('leave.view', $leaveRequest);
        $leaveRequest->load(['user', 'decider', 'attachment']);
        $balance = $balances->forUser($leaveRequest->user, $leaveRequest->start_date->year);
        $consumes = $leaveRequest->type->value !== 'sakit'
            || ! $leaveRequest->attachment && setting('sick_without_letter_cuts_balance', false);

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
            $shouldConsume = $decision['decision'] === 'disetujui'
                && ($lockedLeave->type->value !== 'sakit'
                    || ! $lockedLeave->attachment
                    && setting('sick_without_letter_cuts_balance', false));

            $wasBeyondBalance = $balances->isBeyondBalance($lockedBalance, $lockedLeave->days_count);

            if ($shouldConsume) {
                $lockedBalance->increment('used_days', $lockedLeave->days_count);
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
}
