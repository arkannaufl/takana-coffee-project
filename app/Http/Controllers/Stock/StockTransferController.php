<?php

namespace App\Http\Controllers\Stock;

use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockTransferDecisionRequest;
use App\Http\Requests\Admin\StockTransferRequest;
use App\Models\Branch;
use App\Models\Item;
use App\Models\StockTransfer;
use App\Services\StockService;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('transfers.viewAny');

        $scope = fn () => StockTransfer::query()
            ->when($request->filled('branch_id'), fn ($query) => $query->where(function ($q) use ($request): void {
                $q->where('from_branch_id', $request->integer('branch_id'))
                    ->orWhere('to_branch_id', $request->integer('branch_id'));
            }));

        $transfers = $scope()
            ->with(['fromBranch', 'toBranch', 'requester'])
            ->withCount('items')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when(trim((string) $request->input('q', '')) !== '', function ($query) use ($request): void {
                $cari = '%'.trim((string) $request->input('q')).'%';
                $query->where(fn ($sub) => $sub->where('code', 'like', $cari)->orWhere('note', 'like', $cari));
            })
            ->orderByDesc('id')
            ->paginate(PerPage::resolve())->withQueryString();

        // Metrik mengikuti cakupan cabang, tanpa filter status, agar tab dan
        // kartu menampilkan angka yang konsisten.
        $metricsRow = $scope()
            ->toBase()
            ->selectRaw("SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN status IN ('disetujui', 'diterima') THEN 1 ELSE 0 END) as approved")
            ->selectRaw("SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as rejected")
            ->first();

        $metrics = [
            'pending' => (int) ($metricsRow->pending ?? 0),
            'approved' => (int) ($metricsRow->approved ?? 0),
            'rejected' => (int) ($metricsRow->rejected ?? 0),
        ];

        return view('transfers.index', [
            'transfers' => $transfers,
            'branches' => Branch::query()->orderBy('name')->get(),
            'items' => Item::query()->orderBy('name')->get(['id', 'name']),
            'metrics' => $metrics,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('transfers.create');

        return view('transfers.form', [
            'items' => Item::query()->where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StockTransferRequest $request, StockService $stock): RedirectResponse
    {
        Gate::authorize('transfers.create');

        $data = $request->validated();

        $transfer = DB::transaction(function () use ($data, $request, $stock): StockTransfer {
            $from = (int) $data['from_branch_id'];

            foreach ($data['items'] as $row) {
                $stock->lockBranchItem($from, (int) $row['item_id']);
                $stock->assertAvailable($from, (int) $row['item_id'], (float) $row['qty']);
            }

            $transfer = StockTransfer::create([
                'code' => StockTransfer::nextCode(now()),
                'from_branch_id' => $from,
                'to_branch_id' => (int) $data['to_branch_id'],
                'status' => StockTransferStatus::Menunggu,
                'total_value' => 0,
                'requested_by' => $request->user()->id,
                'note' => $data['note'] ?? null,
            ]);

            $total = 0.0;

            foreach ($data['items'] as $row) {
                $item = Item::query()->whereKey((int) $row['item_id'])->firstOrFail();
                $qty = round((float) $row['qty'], 3);
                $unitCost = (float) $item->unit_price;
                $subtotal = round($qty * $unitCost, 2);
                $total += $subtotal;

                $transfer->items()->create([
                    'item_id' => $item->id,
                    'qty' => $qty,
                    'unit_cost' => $unitCost,
                    'subtotal' => $subtotal,
                ]);
            }

            $transfer->update(['total_value' => round($total, 2)]);

            return $transfer;
        });

        return redirect()
            ->route('transfers.show', $transfer)
            ->with('status', 'Pengajuan transfer dikirim.');
    }

    public function show(StockTransfer $stockTransfer): View
    {
        Gate::authorize('transfers.view', $stockTransfer);

        $stockTransfer->load(['fromBranch', 'toBranch', 'requester', 'decider']);

        return view('transfers.show', [
            'transfer' => $stockTransfer,
            'items' => $stockTransfer->items()->with('item')->orderBy('id')
                ->paginate(PerPage::resolve(), ['*'], 'barang_page')
                ->withQueryString(),
        ]);
    }

    public function decide(StockTransferDecisionRequest $request, StockTransfer $stockTransfer): RedirectResponse
    {
        Gate::authorize('transfers.decide', $stockTransfer);

        $data = $request->validated();

        DB::transaction(function () use ($data, $stockTransfer, $request): void {
            $locked = StockTransfer::query()->whereKey($stockTransfer->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== StockTransferStatus::Menunggu) {
                throw ValidationException::withMessages(['decision' => 'Transfer ini sudah diputuskan.']);
            }

            $locked->update([
                'status' => $data['decision'] === 'setuju' ? StockTransferStatus::Disetujui : StockTransferStatus::Ditolak,
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'reason' => $data['reason'] ?? null,
            ]);
        });

        return redirect()
            ->route('transfers.show', $stockTransfer)
            ->with('status', 'Keputusan transfer disimpan.');
    }

    public function receive(StockTransfer $stockTransfer, StockService $stock): RedirectResponse
    {
        Gate::authorize('transfers.receive', $stockTransfer);

        DB::transaction(function () use ($stockTransfer, $stock): void {
            $locked = StockTransfer::query()->whereKey($stockTransfer->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== StockTransferStatus::Disetujui) {
                throw ValidationException::withMessages(['status' => 'Transfer ini belum disetujui.']);
            }

            foreach ($locked->items()->get() as $row) {
                $stock->lockBranchItem($locked->from_branch_id, $row->item_id);
                $stock->assertAvailable($locked->from_branch_id, $row->item_id, (float) $row->qty);
            }

            foreach ($locked->items()->get() as $row) {
                $stock->record(
                    $locked->from_branch_id,
                    $row->item_id,
                    StockMovementType::TransferKeluar,
                    (float) $row->qty,
                    (float) $row->unit_cost,
                    $locked,
                    auth()->user(),
                    'Transfer keluar '.$locked->code,
                );

                $stock->record(
                    $locked->to_branch_id,
                    $row->item_id,
                    StockMovementType::TransferMasuk,
                    (float) $row->qty,
                    (float) $row->unit_cost,
                    $locked,
                    auth()->user(),
                    'Transfer masuk '.$locked->code,
                );
            }

            $locked->update([
                'status' => StockTransferStatus::Diterima,
                'received_at' => now(),
            ]);
        });

        return redirect()
            ->route('transfers.show', $stockTransfer)
            ->with('status', 'Transfer diterima dan stok dipindahkan.');
    }
}
