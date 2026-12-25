<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\LoginNotification;
use App\Models\ShiftSchedule;
use App\Models\ShiftSwapRequest;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShiftSwapDecisionController extends Controller
{
    public function index(): View
    {
        Gate::authorize('shift-swap.decide');
        $requests = ShiftSwapRequest::query()
            ->with(['requesterSchedule.user', 'targetSchedule.user'])
            ->where('status', 'menunggu')
            ->latest()
            ->paginate(PerPage::resolve())
            ->withQueryString();

        return view('shift-swaps.manager-index', compact('requests'));
    }

    public function approve(ShiftSwapRequest $shiftSwap): RedirectResponse
    {
        Gate::authorize('shift-swap.decide', $shiftSwap);

        $conflict = DB::transaction(function () use ($shiftSwap): ?string {
            $shiftSwap->load(['requesterSchedule', 'targetSchedule']);
            $requester = $shiftSwap->requesterSchedule;
            $target = $shiftSwap->targetSchedule;

            if ($requester === null || $target === null) {
                return 'Jadwal pada pengajuan ini sudah tidak tersedia.';
            }

            $requesterUserId = (int) $requester->user_id;
            $targetUserId = (int) $target->user_id;

            $conflict = $this->conflictReason($requester, $target, $requesterUserId, $targetUserId);

            if ($conflict !== null) {
                return $conflict;
            }

            // Tukar user_id dua jadwal. Baris pemohon diparkir dulu ke tanggal jauh
            // (tanpa event) supaya unique (user_id, work_date) tidak dilanggar saat
            // kedua jadwal berada pada tanggal yang sama.
            $requesterDate = $requester->work_date;

            $requester->updateQuietly(['work_date' => '9999-12-31']);
            $target->update(['user_id' => $requesterUserId]);
            $requester->update(['user_id' => $targetUserId, 'work_date' => $requesterDate]);

            $shiftSwap->update(['status' => 'disetujui', 'decided_by' => auth()->id(), 'decided_at' => now()]);

            foreach ([$requesterUserId, $targetUserId] as $userId) {
                LoginNotification::create(['user_id' => $userId, 'role' => 'staf', 'type' => 'shift_swap', 'payload' => ['request_id' => $shiftSwap->id, 'status' => 'disetujui']]);
            }

            return null;
        });

        if ($conflict !== null) {
            return redirect()->route('shift-swaps.manager.index')->withErrors(['approve' => $conflict]);
        }

        return redirect()->route('shift-swaps.manager.index')->with('status', 'Tukar shift disetujui.');
    }

    public function reject(ShiftSwapRequest $shiftSwap): RedirectResponse
    {
        Gate::authorize('shift-swap.decide', $shiftSwap);
        request()->validate(['note' => ['required', 'string', 'max:255']], ['note.required' => 'Alasan penolakan wajib diisi.']);
        $shiftSwap->update(['status' => 'ditolak', 'note' => request('note'), 'decided_by' => auth()->id(), 'decided_at' => now()]);

        return redirect()->route('shift-swaps.manager.index')->with('status', 'Tukar shift ditolak.');
    }

    /**
     * Tukar tempat hanya aman bila masing-masing pengguna belum punya jadwal lain
     * pada tanggal jadwal lawannya (unique: user_id + work_date).
     */
    private function conflictReason(ShiftSchedule $requester, ShiftSchedule $target, int $requesterUserId, int $targetUserId): ?string
    {
        $requesterBusy = ShiftSchedule::query()
            ->where('user_id', $requesterUserId)
            ->whereDate('work_date', $target->work_date->toDateString())
            ->whereNotIn('id', [$requester->id, $target->id])
            ->exists();

        if ($requesterBusy) {
            return 'Tukar shift tidak bisa disetujui: pemohon sudah punya jadwal lain pada tanggal jadwal target.';
        }

        $targetBusy = ShiftSchedule::query()
            ->where('user_id', $targetUserId)
            ->whereDate('work_date', $requester->work_date->toDateString())
            ->whereNotIn('id', [$requester->id, $target->id])
            ->exists();

        if ($targetBusy) {
            return 'Tukar shift tidak bisa disetujui: target sudah punya jadwal lain pada tanggal jadwal pemohon.';
        }

        return null;
    }
}
