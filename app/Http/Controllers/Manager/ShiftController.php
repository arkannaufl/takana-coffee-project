<?php

namespace App\Http\Controllers\Manager;

use App\Http\Requests\Admin\ShiftRequest;
use App\Models\Shift;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShiftController
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shift::class);

        $cari = trim((string) $request->input('q', ''));

        $shifts = Shift::query()
            ->when($cari !== '', fn ($query) => $query->where('name', 'like', '%'.$cari.'%'))
            ->orderBy('name')
            ->paginate(PerPage::resolve())->withQueryString();

        return view('shifts.index', compact('shifts'));
    }

    public function create(): View
    {
        Gate::authorize('create', Shift::class);

        return view('shifts.form', ['shift' => new Shift]);
    }

    public function store(ShiftRequest $request): RedirectResponse
    {
        Gate::authorize('create', Shift::class);
        Shift::create($request->validated());

        return redirect()->route('shifts.index')->with('status', 'Shift berhasil disimpan.');
    }

    public function edit(Shift $shift): View
    {
        Gate::authorize('update', $shift);

        return view('shifts.form', compact('shift'));
    }

    public function update(ShiftRequest $request, Shift $shift): RedirectResponse
    {
        Gate::authorize('update', $shift);
        $shift->update($request->validated());

        return redirect()->route('shifts.index')->with('status', 'Shift berhasil diperbarui.');
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        Gate::authorize('delete', $shift);
        $shift->delete();

        return redirect()->route('shifts.index')->with('status', 'Shift berhasil dihapus.');
    }
}
