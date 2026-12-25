<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ItemUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ItemRequest;
use App\Models\Item;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Item::class);

        $items = Item::query()->orderBy('name')->paginate(PerPage::resolve())->withQueryString();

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
}
