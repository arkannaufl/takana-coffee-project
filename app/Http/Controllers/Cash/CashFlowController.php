<?php

namespace App\Http\Controllers\Cash;

use App\Http\Controllers\Controller;
use App\Models\CashAccount;
use App\Support\CashFlowQuery;
use Illuminate\Http\Request;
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

        return view('cash.flow', [
            'rows' => $rows,
            'totals' => CashFlowQuery::totals($rows),
            'trend' => $trend,
            'filters' => $filters,
            'accounts' => CashAccount::query()->orderBy('name')->get(),
        ]);
    }
}
