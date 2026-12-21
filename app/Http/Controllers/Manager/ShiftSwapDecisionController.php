<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\LoginNotification;
use App\Models\ShiftSwapRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShiftSwapDecisionController extends Controller
{
    public function index(): View
    {
        Gate::authorize('shift-swap.decide');
        $requests = ShiftSwapRequest::query()->with(['requesterSchedule.user', 'targetSchedule.user'])->where('status', 'menunggu')->latest()->get();

        return view('shift-swaps.manager-index', compact('requests'));
    }

    public function approve(ShiftSwapRequest $shiftSwap): RedirectResponse
    {
        Gate::authorize('shift-swap.decide', $shiftSwap);
        DB::transaction(function () use ($shiftSwap): void {
            $shiftSwap->load(['requesterSchedule', 'targetSchedule']);
            $requester = $shiftSwap->requesterSchedule;
            $target = $shiftSwap->targetSchedule;
            $requesterUserId = $requester->user_id;
            $targetUserId = $target->user_id;

            $temporaryUser = User::withoutEvents(fn () => User::factory()->create([
                'role' => 'staf',
                'branch_id' => $requester->branch_id,
            ]));

            $requester->updateQuietly(['user_id' => $temporaryUser->id]);
            $target->update(['user_id' => $requesterUserId]);
            $requester->update(['user_id' => $targetUserId]);
            $temporaryUser->deleteQuietly();
            $shiftSwap->update(['status' => 'disetujui', 'decided_by' => auth()->id(), 'decided_at' => now()]);

            foreach ([$requesterUserId, $targetUserId] as $userId) {
                LoginNotification::create(['user_id' => $userId, 'role' => 'staf', 'type' => 'shift_swap', 'payload' => ['request_id' => $shiftSwap->id, 'status' => 'disetujui']]);
            }
        });

        return redirect()->route('shift-swaps.manager.index')->with('status', 'Tukar shift disetujui.');
    }

    public function reject(ShiftSwapRequest $shiftSwap): RedirectResponse
    {
        Gate::authorize('shift-swap.decide', $shiftSwap);
        request()->validate(['note' => ['required', 'string', 'max:255']], ['note.required' => 'Alasan penolakan wajib diisi.']);
        $shiftSwap->update(['status' => 'ditolak', 'note' => request('note'), 'decided_by' => auth()->id(), 'decided_at' => now()]);

        return redirect()->route('shift-swaps.manager.index')->with('status', 'Tukar shift ditolak.');
    }
}
