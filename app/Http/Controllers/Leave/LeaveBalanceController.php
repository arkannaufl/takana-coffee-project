<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\LeaveBalanceUpdateRequest;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveBalanceController extends Controller
{
    public function show(?User $user = null, ?LeaveBalanceService $balances = null): View
    {
        $actor = request()->user();
        $target = $user ?? $actor;
        $balance = app(LeaveBalanceService::class)->forUser($target, (int) request('year', now()->year));
        Gate::authorize('leave.balance.view', $balance);

        return view('leaves.balance', [
            'balance' => $balance->load('user'),
            'target' => $target,
            'year' => $balance->year,
        ]);
    }

    public function update(LeaveBalanceUpdateRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('leave.balance.update');
        $balance = app(LeaveBalanceService::class)->forUser($user, (int) $request->integer('year'));
        $balance->update(['quota_days' => $request->integer('quota_days')]);

        return redirect()->route('leaves.balance', ['user' => $user->id, 'year' => $balance->year])
            ->with('status', 'Kuota cuti berhasil diperbarui.');
    }
}
