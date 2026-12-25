<?php

namespace App\Http\Controllers\Cash;

use App\Http\Controllers\Controller;
use App\Models\CashAccount;
use App\Support\CashFlowQuery;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CashFlowController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('cash.report');

        $filters = [
            'from' => $request->string('from')->toString() ?: now()->startOfMonth()->toDateString(),
            'to' => $request->string('to')->toString() ?: now()->toDateString(),
            'cash_account_id' => $request->integer('cash_account_id') ?: null,
        ];

        $request->merge(['from' => $filters['from'], 'to' => $filters['to']]);

        $rows = CashFlowQuery::build($request);

        $trend = $rows
            ->groupBy('date')
            ->map(fn ($group, $date) => [
                'date' => $date,
                'masuk' => (float) $group->sum(fn ($row) => (float) $row['masuk']),
                'keluar' => (float) $group->sum(fn ($row) => (float) $row['keluar']),
            ])
            ->values();

        // Tabel arus kas bisa memuat ratusan baris (hari x akun), jadi dipecah per halaman.
        $halaman = Paginator::resolveCurrentPage();
        $perHalaman = PerPage::resolve();
        $halamanRows = new LengthAwarePaginator(
            $rows->forPage($halaman, $perHalaman)->values(),
            $rows->count(),
            $perHalaman,
            $halaman,
            ['path' => Paginator::resolveCurrentPath(), 'query' => $request->query()],
        );

        return view('cash.flow', [
            'rows' => $halamanRows,
            'totals' => CashFlowQuery::totals($rows),
            'trend' => $trend,
            'filters' => $filters,
            'accounts' => CashAccount::query()->orderBy('name')->get(),
        ]);
    }
}
