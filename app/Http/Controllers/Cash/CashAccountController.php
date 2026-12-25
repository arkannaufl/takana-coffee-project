<?php

namespace App\Http\Controllers\Cash;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cash\CashAccountRequest;
use App\Models\CashAccount;
use App\Support\CashBalance;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CashAccountController extends Controller
{
    public function index(): View
    {
        Gate::authorize('cashAccount.viewAny');

        $accounts = CashAccount::query()->orderBy('name')->paginate(PerPage::resolve())->withQueryString();
        $balances = CashBalance::summary();

        return view('cash.accounts.index', compact('accounts', 'balances'));
    }

    public function create(): View
    {
        Gate::authorize('cashAccount.manage');

        return view('cash.accounts.form', ['account' => new CashAccount]);
    }

    public function store(CashAccountRequest $request): RedirectResponse
    {
        Gate::authorize('cashAccount.manage');

        CashAccount::query()->create($this->payload($request));

        return redirect()->route('cash.accounts.index')->with('status', 'Akun kas berhasil dibuat.');
    }

    public function edit(CashAccount $cashAccount): View
    {
        Gate::authorize('cashAccount.manage');

        return view('cash.accounts.form', ['account' => $cashAccount]);
    }

    public function update(CashAccountRequest $request, CashAccount $cashAccount): RedirectResponse
    {
        Gate::authorize('cashAccount.manage');

        $cashAccount->update($this->payload($request));

        return redirect()->route('cash.accounts.index')->with('status', 'Akun kas berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CashAccountRequest $request): array
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
