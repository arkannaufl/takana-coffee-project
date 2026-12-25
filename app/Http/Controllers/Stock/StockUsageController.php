<?php

namespace App\Http\Controllers\Stock;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StockUsageRequest;
use App\Models\Branch;
use App\Models\Item;
use App\Models\StockUsage;
use App\Services\StockService;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockUsageController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', StockUsage::class);

        $user = $request->user();

        $usages = StockUsage::query()
            ->with(['branch', 'submitter'])
            ->withCount('items')
            ->when($user->role === 'staf', fn ($query) => $query->where('branch_id', $user->branch_id))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('usage_date', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('usage_date', '<=', $request->string('to')->toString()))
            ->orderByDesc('usage_date')
            ->orderByDesc('id')
            ->paginate(PerPage::resolve())->withQueryString();

        return view('stock-usages.index', [
            'usages' => $usages,
            'branches' => $user->role === 'staf'
                ? collect()
                : Branch::query()->orderBy('name')->get(),
            'items' => Item::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit']),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', StockUsage::class);

        $items = Item::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('stock-usages.form', compact('items'));
    }

    public function store(StockUsageRequest $request, StockService $stock): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $usage = DB::transaction(function () use ($data, $user, $stock): StockUsage {
            $usage = StockUsage::create([
                'code' => StockUsage::nextCode(now()),
                'branch_id' => $user->branch_id,
                'usage_date' => $data['usage_date'],
                'submitted_by' => $user->id,
                'note' => $data['note'] ?? null,
            ]);

            foreach ($data['items'] as $row) {
                $item = Item::query()->whereKey($row['item_id'])->firstOrFail();
                $qty = (float) $row['qty'];

                $stock->lockBranchItem($user->branch_id, $item->id);
                $stock->assertAvailable($user->branch_id, $item->id, $qty);

                $unitCost = (float) $item->unit_price;

                $usage->items()->create([
                    'item_id' => $item->id,
                    'qty' => $qty,
                    'unit_cost' => $unitCost,
                    'subtotal' => round($qty * $unitCost, 2),
                ]);

                $stock->record(
                    $user->branch_id,
                    $item->id,
                    StockMovementType::Pemakaian,
                    $qty,
                    $unitCost,
                    $usage,
                    $user,
                    $data['note'] ?? null,
                );
            }

            return $usage;
        });

        return redirect()
            ->route('staff.stock-usage.show', $usage)
            ->with('status', 'Pemakaian stok tersimpan.');
    }

    public function show(StockUsage $stockUsage): View
    {
        Gate::authorize('view', $stockUsage);

        $stockUsage->load(['branch', 'submitter']);

        return view('stock-usages.show', [
            'usage' => $stockUsage,
            'items' => $stockUsage->items()->with('item')->orderBy('id')
                ->paginate(PerPage::resolve(), ['*'], 'barang_page')
                ->withQueryString(),
        ]);
    }
}
