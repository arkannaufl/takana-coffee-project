<?php

namespace App\Http\Controllers\Cash;

use App\Enums\CashTransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\CashTransaction;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CashDraftController extends Controller
{
    public function index(): View
    {
        // Admin boleh melihat daftar draft (matriks PRD: arus kas "lihat"),
        // tetapi konfirmasi dan hapus tetap milik manager keuangan.
        Gate::authorize('cash.viewAny');

        $drafts = CashTransaction::query()
            ->with(['account', 'expenseCategory', 'creator', 'source'])
            ->where('status', CashTransactionStatus::Draft)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(PerPage::resolve())->withQueryString();

        return view('cash.drafts', compact('drafts'));
    }

    public function confirm(CashTransaction $cashTransaction): RedirectResponse
    {
        Gate::authorize('cash.confirm');

        $confirmed = DB::transaction(function () use ($cashTransaction): bool {
            $locked = CashTransaction::query()
                ->whereKey($cashTransaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== CashTransactionStatus::Draft) {
                return false;
            }

            $locked->update([
                'status' => CashTransactionStatus::Final,
                'confirmed_by' => auth()->id(),
                'confirmed_at' => now(),
            ]);

            return true;
        });

        if (! $confirmed) {
            return redirect()->route('cash.drafts.index')->withErrors(['transaction' => 'Transaksi ini sudah final.']);
        }

        return redirect()->route('cash.drafts.index')->with('status', 'Draft kas berhasil dikonfirmasi.');
    }

    public function destroy(CashTransaction $cashTransaction): RedirectResponse
    {
        Gate::authorize('cash.confirm');

        $deleted = DB::transaction(function () use ($cashTransaction): bool {
            $locked = CashTransaction::query()
                ->whereKey($cashTransaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== CashTransactionStatus::Draft) {
                return false;
            }

            $locked->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()->route('cash.drafts.index')->withErrors(['transaction' => 'Hanya draft yang bisa dihapus.']);
        }

        return redirect()->route('cash.drafts.index')->with('status', 'Draft kas berhasil dihapus.');
    }
}
