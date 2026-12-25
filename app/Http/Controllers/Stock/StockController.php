<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockAdjustmentRequest;
use App\Models\Branch;
use App\Models\BranchItemStock;
use App\Models\Item;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('stock.viewAny');

        $totals = StockMovement::query()
            ->selectRaw('branch_id, item_id, SUM(qty) as qty')
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->groupBy('branch_id', 'item_id');

        $overrides = BranchItemStock::query()
            ->selectRaw('branch_id, item_id, min_stock');

        $rows = Branch::query()
            ->joinSub($totals, 'totals', fn ($join) => $join->on('totals.branch_id', '=', 'branches.id'))
            ->join('items', 'items.id', '=', 'totals.item_id')
            ->leftJoinSub($overrides, 'overrides', function ($join): void {
                $join->on('overrides.branch_id', '=', 'totals.branch_id')
                    ->on('overrides.item_id', '=', 'totals.item_id');
            })
            ->select([
                'branches.id as branch_id',
                'branches.name as branch_name',
                'items.id as item_id',
                'items.name as item_name',
                'items.unit as item_unit',
                'totals.qty as qty',
            ])
            ->selectRaw('COALESCE(overrides.min_stock, items.min_stock) as effective_min_stock')
            ->when($request->filled('q'), fn ($query) => $query->where('items.name', 'like', '%'.$request->string('q')->toString().'%'))
            ->when($request->boolean('low'), fn ($query) => $query->whereRaw('totals.qty < COALESCE(overrides.min_stock, items.min_stock)'))
            ->orderBy('branches.name')
            ->orderBy('items.name')
            ->paginate(PerPage::resolve())->withQueryString();

        $branches = Branch::query()->orderBy('name')->get();

        // Angka ringkasan memakai filter cabang/pencarian yang sama, tetapi
        // tidak ikut filter "hanya menipis" supaya tab tetap bisa dibandingkan.
        $summaryRows = Branch::query()
            ->joinSub($totals, 'totals', fn ($join) => $join->on('totals.branch_id', '=', 'branches.id'))
            ->join('items', 'items.id', '=', 'totals.item_id')
            ->leftJoinSub($overrides, 'overrides', function ($join): void {
                $join->on('overrides.branch_id', '=', 'totals.branch_id')
                    ->on('overrides.item_id', '=', 'totals.item_id');
            })
            ->selectRaw('SUM(CASE WHEN totals.qty < COALESCE(overrides.min_stock, items.min_stock) THEN 1 ELSE 0 END) as menipis')
            ->selectRaw('SUM(CASE WHEN totals.qty >= COALESCE(overrides.min_stock, items.min_stock) THEN 1 ELSE 0 END) as aman')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COUNT(DISTINCT items.id) as barang')
            ->selectRaw('SUM(totals.qty * items.unit_price) as nilai')
            ->when($request->filled('q'), fn ($query) => $query->where('items.name', 'like', '%'.$request->string('q')->toString().'%'))
            ->first();

        $summary = [
            'total' => (int) ($summaryRows->total ?? 0),
            'aman' => (int) ($summaryRows->aman ?? 0),
            'menipis' => (int) ($summaryRows->menipis ?? 0),
            'barang' => (int) ($summaryRows->barang ?? 0),
            'nilai' => (float) ($summaryRows->nilai ?? 0),
        ];

        return view('stock.index', compact('rows', 'branches', 'summary'));
    }

    public function movements(Request $request): View
    {
        Gate::authorize('stock.viewAny');

        $movements = StockMovement::query()
            ->with(['branch', 'item', 'user'])
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('item_id'), fn ($query) => $query->where('item_id', $request->integer('item_id')))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')->toString()))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->string('to')->toString()))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(PerPage::resolve())->withQueryString();

        $branches = Branch::query()->orderBy('name')->get();
        $items = Item::query()->orderBy('name')->get();

        return view('stock.movements', compact('movements', 'branches', 'items'));
    }

    public function adjust(StockAdjustmentRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();

        $stock->adjust(
            $data['branch_id'],
            $data['item_id'],
            (float) $data['qty'],
            $data['direction'],
            $data['note'],
            $request->user(),
        );

        return redirect()
            ->route('stock.index')
            ->with('status', 'Penyesuaian stok tersimpan.');
    }
}
