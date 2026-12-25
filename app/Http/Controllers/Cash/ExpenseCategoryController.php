<?php

namespace App\Http\Controllers\Cash;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cash\ExpenseCategoryRequest;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExpenseCategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('expenseCategory.viewAny');

        $categories = ExpenseCategory::query()->orderBy('code')->paginate(PerPage::resolve())->withQueryString();

        return view('cash.categories.index', compact('categories'));
    }

    public function create(): View
    {
        Gate::authorize('expenseCategory.manage');

        return view('cash.categories.form', ['category' => new ExpenseCategory]);
    }

    public function store(ExpenseCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('expenseCategory.manage');

        ExpenseCategory::query()->create($this->payload($request));

        return redirect()->route('cash.categories.index')->with('status', 'Kategori pengeluaran berhasil dibuat.');
    }

    public function edit(ExpenseCategory $expenseCategory): View
    {
        Gate::authorize('expenseCategory.manage');

        return view('cash.categories.form', ['category' => $expenseCategory]);
    }

    public function update(ExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        Gate::authorize('expenseCategory.manage');

        $expenseCategory->update($this->payload($request));

        return redirect()->route('cash.categories.index')->with('status', 'Kategori pengeluaran berhasil diperbarui.');
    }

    public function destroy(ExpenseCategory $expenseCategory): RedirectResponse
    {
        Gate::authorize('expenseCategory.manage');

        if ($expenseCategory->is_system) {
            return redirect()->route('cash.categories.index')->withErrors(['category' => 'Kategori sistem tidak boleh dihapus.']);
        }

        if (CashTransaction::query()->where('expense_category_id', $expenseCategory->id)->exists()) {
            return redirect()->route('cash.categories.index')->withErrors(['category' => 'Kategori sudah dipakai transaksi kas; nonaktifkan saja.']);
        }

        $expenseCategory->delete();

        return redirect()->route('cash.categories.index')->with('status', 'Kategori pengeluaran berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ExpenseCategoryRequest $request): array
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
