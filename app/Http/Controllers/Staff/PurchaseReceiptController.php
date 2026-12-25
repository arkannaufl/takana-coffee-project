<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AttachmentKind;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\PurchaseStatus;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PurchaseReceiptRequest;
use App\Models\ActivityLog;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\PurchaseRequest;
use App\Services\AttachmentService;
use App\Services\StockService;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseReceiptController extends Controller
{
    public function create(PurchaseRequest $purchaseRequest): View
    {
        Gate::authorize('receive', $purchaseRequest);

        $purchaseRequest->load(['branch', 'requester', 'items.item']);

        return view('purchases.receive', [
            'purchase' => $purchaseRequest,
            'accounts' => CashAccount::query()->where('is_active', true)->orderBy('name')->get(),
            'drafts' => CashTransaction::query()
                ->with(['account', 'expenseCategory'])
                ->where('source_type', $purchaseRequest->getMorphClass())
                ->where('source_id', $purchaseRequest->getKey())
                ->orderByDesc('id')
                ->paginate(PerPage::resolve(), ['*'], 'draft_page')
                ->withQueryString(),
        ]);
    }

    public function store(
        PurchaseReceiptRequest $request,
        PurchaseRequest $purchaseRequest,
        AttachmentService $attachments,
        StockService $stock,
    ): RedirectResponse {
        Gate::authorize('receive', $purchaseRequest);

        $data = $request->validated();

        DB::transaction(function () use ($data, $purchaseRequest, $request, $attachments, $stock): void {
            $locked = PurchaseRequest::query()->whereKey($purchaseRequest->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [PurchaseStatus::Disetujui, PurchaseStatus::DisetujuiSebagian], true)) {
                throw ValidationException::withMessages(['status' => 'Pengajuan ini belum disetujui.']);
            }

            $received = collect($data['items'])->keyBy(fn ($row) => (int) $row['id']);
            $total = 0.0;
            $shortages = [];

            foreach ($locked->items()->get() as $row) {
                $qty = round((float) ($received->get($row->id)['qty_received'] ?? 0), 3);
                $approved = (float) $row->qty_approved;

                $row->update(['qty_received' => $qty]);

                if ($qty > 0) {
                    $stock->record(
                        $locked->branch_id,
                        $row->item_id,
                        StockMovementType::Penerimaan,
                        $qty,
                        (float) $row->unit_price,
                        $locked,
                        $request->user(),
                        'Penerimaan '.$locked->code,
                    );
                }

                $total += round($qty * (float) $row->unit_price, 2);

                if ($qty < $approved) {
                    $shortages[] = sprintf(
                        '%s: disetujui %s, diterima %s (selisih %s)',
                        $row->item?->name ?? 'Barang',
                        number_format($approved, 3, ',', '.'),
                        number_format($qty, 3, ',', '.'),
                        number_format($approved - $qty, 3, ',', '.'),
                    );
                }
            }

            foreach ((array) $request->file('foto_barang', []) as $file) {
                $attachments->store($file, $locked, AttachmentKind::FotoBarang, $request->user());
            }

            foreach ((array) $request->file('nota', []) as $file) {
                $attachments->store($file, $locked, AttachmentKind::Nota, $request->user());
            }

            $category = ExpenseCategory::query()->where('code', '1.2')->firstOrFail();

            CashTransaction::create([
                'date' => $data['received_at'],
                'type' => CashTransactionType::Keluar,
                'cash_account_id' => $data['cash_account_id'],
                'expense_category_id' => $category->id,
                'amount' => round($total, 2),
                'status' => CashTransactionStatus::Draft,
                'source_type' => $locked->getMorphClass(),
                'source_id' => $locked->id,
                'created_by' => $request->user()->id,
                'note' => 'Penerimaan barang '.$locked->code,
            ]);

            $locked->update([
                'status' => PurchaseStatus::Diterima,
                'received_at' => $data['received_at'],
            ]);

            if ($shortages !== []) {
                ActivityLog::create([
                    'user_id' => $request->user()->id,
                    'action' => 'receive',
                    'subject_type' => $locked->getMorphClass(),
                    'subject_id' => $locked->id,
                    'description' => 'Penerimaan '.$locked->code.' dengan selisih — '.implode('; ', $shortages),
                    'new_values' => ['shortages' => $shortages],
                    'ip' => $request->ip(),
                ]);
            }
        });

        return redirect()
            ->route('purchases.show', $purchaseRequest)
            ->with('status', 'Penerimaan barang disimpan dan draft kas dibuat.');
    }
}
