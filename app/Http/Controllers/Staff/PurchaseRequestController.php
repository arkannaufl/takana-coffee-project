<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\PurchaseRequestStoreRequest;
use App\Models\Branch;
use App\Models\Item;
use App\Models\PurchaseRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('purchase.viewAny');

        $user = $request->user();

        $purchases = PurchaseRequest::query()
            ->with(['branch', 'requester'])
            ->withCount('items')
            ->when($user->role === 'staf', fn ($query) => $query->where('requested_by', $user->id))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('purchases.index', [
            'purchases' => $purchases,
            'branches' => Branch::query()->orderBy('name')->get(),
            'forStaff' => $user->role === 'staf',
        ]);
    }

    public function create(): View
    {
        Gate::authorize('purchase.create');

        return view('purchases.form', [
            'items' => Item::query()->where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::query()->orderBy('name')->get(),
        ]);
    }

    public function store(PurchaseRequestStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $purchase = DB::transaction(function () use ($data, $user): PurchaseRequest {
            $purchase = PurchaseRequest::create([
                'code' => PurchaseRequest::nextCode(now()),
                'branch_id' => $data['branch_id'],
                'requested_by' => $user->id,
                'status' => 'menunggu',
                'total_requested' => 0,
                'total_approved' => 0,
                'needed_at' => $data['needed_at'],
                'submitted_at' => now(),
                'note' => $data['note'] ?? null,
            ]);

            $total = 0.0;

            foreach ($data['items'] as $row) {
                $item = Item::query()->whereKey($row['item_id'])->firstOrFail();
                $qty = (float) $row['qty_requested'];
                $unitPrice = (float) $item->unit_price;
                $subtotal = round($qty * $unitPrice, 2);
                $total += $subtotal;

                $purchase->items()->create([
                    'item_id' => $item->id,
                    'qty_requested' => $qty,
                    'qty_approved' => 0,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);
            }

            $purchase->update(['total_requested' => round($total, 2)]);

            return $purchase;
        });

        return redirect()
            ->route('staff.purchase-requests.show', $purchase)
            ->with('status', 'Pengajuan pembelian dikirim.');
    }

    public function show(PurchaseRequest $purchaseRequest): View
    {
        Gate::authorize('purchase.view', $purchaseRequest);

        $purchaseRequest->load([
            'branch',
            'requester',
            'items.item',
            'decisions.actor',
            'cashTransaction.account',
            'cashTransaction.expenseCategory',
        ]);

        return view('purchases.show', ['purchase' => $purchaseRequest]);
    }
}
