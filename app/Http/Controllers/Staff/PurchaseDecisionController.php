<?php

namespace App\Http\Controllers\Staff;

use App\Enums\PurchaseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PurchaseDecisionRequest;
use App\Models\PurchaseDecision;
use App\Models\PurchaseRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PurchaseDecisionController extends Controller
{
    public function store(PurchaseDecisionRequest $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        Gate::authorize('purchase.decide', $purchaseRequest);

        $data = $request->validated();

        DB::transaction(function () use ($data, $purchaseRequest, $request): void {
            $locked = PurchaseRequest::query()->whereKey($purchaseRequest->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PurchaseStatus::Menunggu) {
                throw ValidationException::withMessages(['action' => 'Pengajuan ini sudah diputuskan.']);
            }

            $approvedQty = collect($data['items'])->keyBy(fn ($row) => (int) $row['id']);

            $total = 0.0;
            $allFull = true;
            $allZero = true;

            foreach ($locked->items()->get() as $row) {
                $qty = (float) ($approvedQty->get($row->id)['qty_approved'] ?? 0);
                $qty = round($qty, 3);

                $row->update(['qty_approved' => $qty]);
                $total += round($qty * (float) $row->unit_price, 2);

                if ($qty < (float) $row->qty_requested) {
                    $allFull = false;
                }

                if ($qty > 0) {
                    $allZero = false;
                }
            }

            $status = match (true) {
                $allFull => PurchaseStatus::Disetujui,
                $allZero => PurchaseStatus::Ditolak,
                default => PurchaseStatus::DisetujuiSebagian,
            };

            PurchaseDecision::create([
                'purchase_request_id' => $locked->id,
                'actor_id' => $request->user()->id,
                'action' => $data['action'],
                'amount_approved' => round($total, 2),
                'reason' => $data['reason'] ?? null,
            ]);

            $locked->update([
                'status' => $status,
                'total_approved' => round($total, 2),
            ]);
        });

        return redirect()
            ->route('purchases.show', $purchaseRequest)
            ->with('status', 'Keputusan pengajuan disimpan.');
    }
}
