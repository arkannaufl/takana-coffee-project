<?php

namespace App\Http\Controllers\Cash;

use App\Http\Controllers\Controller;
use App\Support\ProfitLossQuery;
use App\Support\Tabel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProfitLossController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('cash.profitLoss');

        $filters = [
            'from' => $request->string('from')->toString() ?: now()->startOfMonth()->toDateString(),
            'to' => $request->string('to')->toString() ?: now()->toDateString(),
            'period' => $request->string('period')->toString() === 'bulanan' ? 'bulanan' : 'harian',
        ];

        $request->merge($filters);

        $report = ProfitLossQuery::build($request);

        return view('cash.profit-loss', [
            'filters' => $filters,
            'report' => $report,
            'periodeTabel' => Tabel::dari($report['rows'], 'periode_page'),
            'kategoriTabel' => Tabel::dari($report['by_category'], 'kategori_page'),
            'categorySeries' => [
                'labels' => array_map(fn ($row) => $row['name'], $report['by_category']),
                'values' => array_map(fn ($row) => (float) $row['total'], $report['by_category']),
            ],
            'periodSeries' => [
                'labels' => array_map(fn ($row) => $row['label'], $report['rows']),
                'masuk' => array_map(fn ($row) => (float) $row['masuk'], $report['rows']),
                'keluar' => array_map(fn ($row) => (float) $row['keluar'], $report['rows']),
            ],
        ]);
    }
}
