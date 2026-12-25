<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShiftSwapRequest as ShiftSwapFormRequest;
use App\Models\LoginNotification;
use App\Models\ShiftSchedule;
use App\Models\ShiftSwapRequest;
use App\Models\User;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShiftSwapController extends Controller
{
    public function index(): View
    {
        $requests = ShiftSwapRequest::query()
            ->with(['requesterSchedule.user', 'targetSchedule.user'])
            ->whereHas('requesterSchedule', fn ($query) => $query->where('user_id', auth()->id()))
            ->latest()
            ->paginate(PerPage::resolve())
            ->withQueryString();

        $schedules = ShiftSchedule::query()->with(['shift', 'branch'])->upcoming()->where('user_id', auth()->id())->get();
        $targets = ShiftSchedule::query()->with(['user', 'shift', 'branch'])->upcoming()->where('user_id', '!=', auth()->id())->get();

        return view('shift-swaps.index', compact('requests', 'schedules', 'targets'));
    }

    public function create(): View
    {
        $schedules = ShiftSchedule::query()->with(['shift', 'branch'])->upcoming()->where('user_id', auth()->id())->get();
        $targets = ShiftSchedule::query()->with(['user', 'shift', 'branch'])->upcoming()->where('user_id', '!=', auth()->id())->get();

        return view('shift-swaps.form', compact('schedules', 'targets'));
    }

    public function store(ShiftSwapFormRequest $request): RedirectResponse
    {
        $swap = ShiftSwapRequest::create($request->validated());
        $managerIds = User::query()->where('role', 'manager')->where('division', 'operasional')->pluck('id');

        foreach ($managerIds as $managerId) {
            LoginNotification::create([
                'user_id' => $managerId,
                'role' => 'manager',
                'type' => 'shift_swap',
                'payload' => ['request_id' => $swap->id],
            ]);
        }

        return redirect()->route('shift-swaps.index')->with('status', 'Pengajuan tukar shift dikirim.');
    }

    public function destroy(ShiftSwapRequest $shiftSwap): RedirectResponse
    {
        abort_unless($shiftSwap->requesterSchedule?->user_id === auth()->id() && $shiftSwap->status === 'menunggu', 403);
        $shiftSwap->delete();

        return redirect()->route('shift-swaps.index')->with('status', 'Pengajuan dibatalkan.');
    }
}
