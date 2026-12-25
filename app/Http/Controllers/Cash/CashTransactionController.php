<?php

namespace App\Http\Controllers\Cash;

use App\Enums\CashTransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cash\CashTransactionRequest;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CashTransactionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('cash.viewAny');

        $filters = [
            'from' => $request->string('from')->toString(),
            'to' => $request->string('to')->toString(),
            'cash_account_id' => $request->integer('cash_account_id') ?: null,
            'type' => $request->string('type')->toString(),
            'status' => $request->string('status')->toString(),
            'q' => $request->string('q')->toString(),
        ];

        $transactions = CashTransaction::query()
            ->with(['account', 'expenseCategory', 'creator'])
            ->when($filters['from'] !== '', fn ($q) => $q->whereDate('date', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn ($q) => $q->whereDate('date', '<=', $filters['to']))
            ->when($filters['cash_account_id'] !== null, fn ($q) => $q->where('cash_account_id', $filters['cash_account_id']))
            ->when($filters['type'] !== '', fn ($q) => $q->where('type', $filters['type']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['q'] !== '', fn ($q) => $q->where('note', 'like', '%'.$filters['q'].'%'))
            ->orderByDesc('date')
            ->orderByDesc('id');

        $totals = [
            'masuk' => (float) (clone $transactions)->where('type', 'masuk')->sum('amount'),
            'keluar' => (float) (clone $transactions)->where('type', 'keluar')->sum('amount'),
        ];

        $transactions = $transactions->paginate(PerPage::resolve())->withQueryString();
        $accounts = CashAccount::query()->orderBy('name')->get();

        return view('cash.index', compact('transactions', 'accounts', 'filters', 'totals'));
    }

    public function create(): View
    {
        Gate::authorize('cash.create');

        return view('cash.form', [
            'transaction' => new CashTransaction,
            'accounts' => CashAccount::query()->where('is_active', true)->orderBy('name')->get(),
            'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(CashTransactionRequest $request): RedirectResponse
    {
        Gate::authorize('cash.create');

        CashTransaction::query()->create($this->payload($request) + [
            'status' => CashTransactionStatus::Final,
            'source_type' => null,
            'source_id' => null,
            'created_by' => $request->user()->id,
            'confirmed_by' => null,
            'confirmed_at' => null,
        ]);

        return redirect()->route('manager.cash.index')->with('status', 'Transaksi kas berhasil dicatat.');
    }

    public function show(CashTransaction $cashTransaction): View
    {
        Gate::authorize('cash.viewAny');

        $cashTransaction->load(['account', 'expenseCategory', 'creator', 'confirmer', 'source']);

        return view('cash.show', ['transaction' => $cashTransaction]);
    }

    public function edit(CashTransaction $cashTransaction): View
    {
        Gate::authorize('cash.update');

        $this->ensureManual($cashTransaction);

        return view('cash.form', [
            'transaction' => $cashTransaction,
            'accounts' => CashAccount::query()->where('is_active', true)->orderBy('name')->get(),
            'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function update(CashTransactionRequest $request, CashTransaction $cashTransaction): RedirectResponse
    {
        Gate::authorize('cash.update');

        $this->ensureManual($cashTransaction);

        $cashTransaction->update($this->payload($request));

        return redirect()->route('manager.cash.index')->with('status', 'Transaksi kas berhasil diperbarui.');
    }

    public function destroy(CashTransaction $cashTransaction): RedirectResponse
    {
        Gate::authorize('cash.delete');

        $this->ensureManual($cashTransaction);

        $cashTransaction->delete();

        return redirect()->route('manager.cash.index')->with('status', 'Transaksi kas berhasil dihapus.');
    }

    /**
     * Hanya transaksi manual yang sudah final yang boleh diubah atau dihapus.
     * Transaksi ber-`source` berasal dari penerimaan barang dan hanya boleh
     * bergerak lewat alur konfirmasi/hapus draft.
     */
    private function ensureManual(CashTransaction $cashTransaction): void
    {
        abort_if(
            $cashTransaction->source_type !== null,
            403,
            'Transaksi dari penerimaan barang tidak bisa diubah; konfirmasi atau hapus draftnya.',
        );

        abort_if(
            $cashTransaction->status !== CashTransactionStatus::Final,
            403,
            'Hanya transaksi final yang bisa diubah atau dihapus.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CashTransactionRequest $request): array
    {
        $data = $request->validated();
        $data['note'] = $data['note'] ?? null;

        if ($data['type'] === 'masuk') {
            $data['expense_category_id'] = null;
        }

        return $data;
    }
}
