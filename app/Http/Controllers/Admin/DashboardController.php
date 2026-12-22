<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\User;
use App\Support\CashBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $cashToday = null;

        if (Gate::allows('cash.report')) {
            $masuk = 0.0;
            $keluar = 0.0;

            foreach (CashAccount::query()->orderBy('name')->get() as $account) {
                $summary = CashTransaction::query()
                    ->selectRaw('type, SUM(amount) as total')
                    ->where('cash_account_id', $account->id)
                    ->where('status', 'final')
                    ->whereDate('date', now()->toDateString())
                    ->groupBy('type')
                    ->pluck('total', 'type');

                $masuk += (float) ($summary['masuk'] ?? 0);
                $keluar += (float) ($summary['keluar'] ?? 0);
            }

            $balances = CashBalance::summary();

            $cashToday = [
                'masuk' => number_format($masuk, 2, '.', ''),
                'keluar' => number_format($keluar, 2, '.', ''),
                'saldo' => number_format(array_sum(array_map(fn ($row) => (float) $row['saldo'], $balances)), 2, '.', ''),
            ];
        }

        return view('dashboards.admin', [
            'userCount' => User::count(),
            'adminCount' => User::where('role', 'admin')->count(),
            'managerCount' => User::where('role', 'manager')->count(),
            'staffCount' => User::where('role', 'staf')->count(),
            'cashToday' => $cashToday,
        ]);
    }
}
