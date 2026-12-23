<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Branch;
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
            // Mutasi hari ini dihitung dari akun aktif saja, sama seperti CashBalance::summary().
            $sums = CashTransaction::query()
                ->selectRaw('type, SUM(amount) as total')
                ->whereIn('cash_account_id', CashAccount::query()->where('is_active', true)->select('id'))
                ->where('status', 'final')
                ->whereDate('date', now()->toDateString())
                ->groupBy('type')
                ->pluck('total', 'type');

            $balances = CashBalance::summary();

            $cashToday = [
                'masuk' => number_format((float) ($sums['masuk'] ?? 0), 2, '.', ''),
                'keluar' => number_format((float) ($sums['keluar'] ?? 0), 2, '.', ''),
                'saldo' => number_format(array_sum(array_map(fn ($row) => (float) $row['saldo'], $balances)), 2, '.', ''),
            ];
        }

        // Tren presensi tujuh hari terakhir: satu titik per tanggal, dihitung
        // dari baris presensi yang benar-benar tercatat.
        $trend = Attendance::query()
            ->selectRaw('work_date, COUNT(*) as jumlah')
            ->whereBetween('work_date', [today()->subDays(6), today()])
            ->groupBy('work_date')
            ->pluck('jumlah', 'work_date');

        $attendanceTrend = collect(range(6, 0))->map(function (int $back) use ($trend) {
            $date = today()->subDays($back);

            return [
                'date' => $date->copy(),
                'label' => $date->translatedFormat('D'),
                'count' => (int) ($trend[$date->toDateString()] ?? 0),
            ];
        })->all();

        return view('dashboards.admin', [
            'userCount' => User::count(),
            'adminCount' => User::where('role', 'admin')->count(),
            'managerCount' => User::where('role', 'manager')->count(),
            'staffCount' => User::where('role', 'staf')->count(),
            'cashToday' => $cashToday,
            'branchCount' => Branch::where('is_active', true)->count(),
            'attendanceToday' => Attendance::whereDate('work_date', today())->count(),
            'attendanceTrend' => $attendanceTrend,
        ]);
    }
}
