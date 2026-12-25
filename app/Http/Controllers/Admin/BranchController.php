<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BranchRequest;
use App\Models\Branch;
use App\Models\StockMovement;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Branch::class);

        $cari = trim((string) $request->input('q', ''));

        $branches = Branch::query()
            ->when($cari !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('name', 'like', '%'.$cari.'%')
                ->orWhere('address', 'like', '%'.$cari.'%')))
            ->orderBy('name')
            ->paginate(PerPage::resolve())->withQueryString();

        return view('branches.index', compact('branches'));
    }

    public function create(): View
    {
        Gate::authorize('create', Branch::class);

        return view('branches.form', ['branch' => new Branch]);
    }

    public function store(BranchRequest $request): RedirectResponse
    {
        Gate::authorize('create', Branch::class);

        Branch::create($this->payload($request));

        return redirect()->route('branches.index')->with('status', 'Cabang berhasil dibuat.');
    }

    public function edit(Branch $branch): View
    {
        Gate::authorize('update', $branch);

        return view('branches.form', compact('branch'));
    }

    public function update(BranchRequest $request, Branch $branch): RedirectResponse
    {
        Gate::authorize('update', $branch);

        $branch->update($this->payload($request));

        return redirect()->route('branches.index')->with('status', 'Cabang berhasil diperbarui.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        Gate::authorize('delete', $branch);

        if ($branch->users()->exists()) {
            return back()->withErrors(['branch' => 'Cabang masih punya karyawan aktif.']);
        }

        // P5: tambahkan pengecekan StockMovement::where('branch_id', $branch->id)->exists()
        // agar cabang dengan riwayat stok tidak ikut terhapus (cascade diam-diam).

        $branch->delete();

        return redirect()->route('branches.index')->with('status', 'Cabang berhasil dihapus.');
    }

    /**
     * Hapus beberapa cabang sekaligus. Cabang yang masih punya karyawan atau
     * riwayat stok dilewati agar data transaksi tidak ikut hilang.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $branches = Branch::query()->whereIn('id', $data['ids'])->get();

        foreach ($branches as $branch) {
            Gate::authorize('delete', $branch);
        }

        $terhapus = 0;
        $dilewati = 0;

        foreach ($branches as $branch) {
            if ($branch->users()->exists() || StockMovement::query()->where('branch_id', $branch->id)->exists()) {
                $dilewati++;

                continue;
            }

            $branch->delete();
            $terhapus++;
        }

        return redirect()->route('branches.index')
            ->with('status', $terhapus.' cabang dihapus.')
            ->with('bulk_dilewati', $dilewati ? $dilewati.' cabang dilewati karena masih punya karyawan atau riwayat stok.' : null);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(BranchRequest $request): array
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
