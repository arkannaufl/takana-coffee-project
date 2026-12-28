<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveBalanceController extends Controller
{
    public function show(?User $user = null): View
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
}
