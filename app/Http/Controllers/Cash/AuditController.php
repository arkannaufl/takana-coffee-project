<?php

namespace App\Http\Controllers\Cash;

use App\Http\Controllers\Controller;
use App\Models\CashAccount;
use App\Support\AuditQuery;
use App\Support\Tabel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('cash.audit');

        $filters = [
            'period_end' => AuditQuery::window($request)['period_end'],
            'cash_account_id' => $request->integer('cash_account_id') ?: null,
        ];

        // Jendela & filter dinormalkan sekali, lalu seluruh angka diambil dari
        // AuditQuery — tidak ada perhitungan di controller.
        $request->merge($filters);

        $monthly = AuditQuery::monthly($request);

        return view('cash.audit', [
            'filters' => $filters,
            'window' => $monthly['window'],
            'rows' => $monthly['rows'],
            'rowsTabel' => Tabel::dari($monthly['rows'], 'bulan_page'),
            'totals' => $monthly['totals'],
            'byCategory' => Tabel::dari(AuditQuery::byCategory($request), 'kategori_page'),
            'byAccount' => Tabel::dari(AuditQuery::byAccount($request), 'akun_page'),
            'drafts' => AuditQuery::drafts($request),
            'consistency' => AuditQuery::consistency($request),
            'accounts' => CashAccount::query()->where('is_active', true)->orderBy('name')->get(),
            'chartSeries' => [
                'labels' => array_column($monthly['rows'], 'label'),
                'masuk' => array_map(fn ($row) => (float) $row['masuk'], $monthly['rows']),
                'keluar' => array_map(fn ($row) => (float) $row['keluar'], $monthly['rows']),
                'net' => array_map(fn ($row) => (float) $row['net'], $monthly['rows']),
            ],
        ]);
    }
}
