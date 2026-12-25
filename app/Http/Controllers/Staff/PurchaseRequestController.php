<?php

namespace App\Http\Controllers\Staff;

use App\Enums\CashTransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\PurchaseRequestStoreRequest;
use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Support\PerPage;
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

        $scope = fn () => PurchaseRequest::query()
            ->when($user->role === 'staf', fn ($query) => $query->where('requested_by', $user->id))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')));

        $purchases = $scope()
            ->with(['branch', 'requester'])
            ->withCount('items')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when(trim((string) $request->input('q', '')) !== '', function ($query) use ($request): void {
                $cari = '%'.trim((string) $request->input('q')).'%';
                $query->where(fn ($sub) => $sub->where('code', 'like', $cari)->orWhere('note', 'like', $cari));
            })
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(PerPage::resolve())->withQueryString();

        // Metrik memakai cakupan yang sama (pemohon/cabang), tanpa filter status,
        // supaya angka kartu tidak berubah saat tab status dipilih.
        $metricsRow = $scope()
            ->toBase()
            ->selectRaw("SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'menunggu' THEN total_requested ELSE 0 END), 0) as pending_amount")
            ->selectRaw("SUM(CASE WHEN status IN ('disetujui', 'diterima') THEN 1 ELSE 0 END) as approved")
            ->selectRaw("SUM(CASE WHEN status = 'disetujui_sebagian' THEN 1 ELSE 0 END) as partially_approved")
            ->selectRaw("SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as rejected")
            ->first();

        $metrics = [
            'pending' => (int) ($metricsRow->pending ?? 0),
            'pending_amount' => (float) ($metricsRow->pending_amount ?? 0),
            'approved' => (int) ($metricsRow->approved ?? 0),
            'partially_approved' => (int) ($metricsRow->partially_approved ?? 0),
            'rejected' => (int) ($metricsRow->rejected ?? 0),
        ];

        return view('purchases.index', [
            'purchases' => $purchases,
            'branches' => Branch::query()->orderBy('name')->get(),
            // Modal buat pengajuan butuh daftar barang aktif.
            'items' => $user->can('purchase.create')
                ? Item::query()->where('is_active', true)->orderBy('name')->get()
                : collect(),
            'forStaff' => $user->role === 'staf',
            'metrics' => $metrics,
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

        return view('purchases.show', [
            'purchase' => $purchaseRequest,
            // Tabel rincian dipaginasi; daftar penuh tetap dipakai formulir keputusan
            // supaya semua baris ikut terkirim.
            'items' => $purchaseRequest->items()->with('item')->orderBy('id')
                ->paginate(PerPage::resolve(), ['*'], 'barang_page')
                ->withQueryString(),
            // Modal terima barang butuh daftar akun kas aktif.
            'accounts' => Gate::allows('receive', $purchaseRequest)
                ? CashAccount::query()->where('is_active', true)->orderBy('name')->get()
                : collect(),
            // Draft kas dari penerimaan pengajuan ini; dulu tampil di halaman penerimaan.
            'drafts' => Gate::allows('receive', $purchaseRequest)
                ? CashTransaction::query()
                    ->where('source_type', $purchaseRequest->getMorphClass())
                    ->where('source_id', $purchaseRequest->id)
                    ->where('status', CashTransactionStatus::Draft)
                    ->with('account')
                    ->orderByDesc('date')
                    ->get()
                : collect(),
        ]);
    }
}
