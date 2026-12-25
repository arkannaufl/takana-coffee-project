<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ItemUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ItemRequest;
use App\Models\Item;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Item::class);

        $cari = trim((string) $request->input('q', ''));

        $items = Item::query()
            // Pencarian toolbar: nama barang atau satuan.
            ->when($cari !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('name', 'like', '%'.$cari.'%')
                ->orWhere('unit', 'like', '%'.$cari.'%')))
            ->orderBy('name')
            ->paginate(PerPage::resolve())->withQueryString();

        return view('items.index', [
            'items' => $items,
            'units' => ItemUnit::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Item::class);

        return view('items.form', [
            'item' => new Item,
            'units' => ItemUnit::cases(),
        ]);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        Gate::authorize('create', Item::class);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        Item::create($data);

        return redirect()->route('items.index')->with('status', 'Barang berhasil dibuat.');
    }

    public function edit(Item $item): View
    {
        Gate::authorize('update', $item);

        return view('items.form', [
            'item' => $item,
            'units' => ItemUnit::cases(),
        ]);
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        Gate::authorize('update', $item);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $item->update($data);

        return redirect()->route('items.index')->with('status', 'Barang berhasil diperbarui.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        $item->delete();

        return redirect()->route('items.index')->with('status', 'Barang berhasil dihapus.');
    }

    /**
     * Hapus beberapa barang sekaligus dari checkbox tabel.
     * Barang yang masih dipakai transaksi (FK restrict) dilewati, bukan menggagalkan semua.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $items = Item::query()->whereIn('id', $data['ids'])->get();

        foreach ($items as $item) {
            Gate::authorize('delete', $item);
        }

        $terhapus = 0;
        $dilewati = 0;

        foreach ($items as $item) {
            try {
                $item->delete();
                $terhapus++;
            } catch (\Throwable) {
                $dilewati++;
            }
        }

        return redirect()->route('items.index')
            ->with('status', $terhapus.' barang dihapus.')
            ->with('bulk_dilewati', $dilewati ? $dilewati.' barang dilewati karena masih dipakai transaksi.' : null);
    }
}
