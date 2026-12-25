<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ScheduleRequest;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('schedule.viewAny');

        $schedules = ShiftSchedule::query()
            ->with(['user', 'shift', 'branch'])
            ->when($request->filled('work_date'), fn ($query) => $query->whereDate('work_date', $request->string('work_date')->toString()))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when(trim((string) $request->input('q', '')) !== '', function ($query) use ($request): void {
                $cari = '%'.trim((string) $request->input('q')).'%';
                $query->where(fn ($sub) => $sub
                    ->whereHas('user', fn ($u) => $u->where('name', 'like', $cari))
                    ->orWhereHas('shift', fn ($s) => $s->where('name', 'like', $cari)));
            })
            ->when(auth()->user()->role === 'manager', fn ($query) => $query->where('branch_id', auth()->user()->branch_id))
            ->orderBy('work_date')
            ->paginate(PerPage::resolve())->withQueryString();

        // Modal tambah/ubah di halaman index butuh opsi select yang sama dengan form penuh.
        return view('schedules.index', [
            'schedules' => $schedules,
            ...$this->formData(new ShiftSchedule),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('schedule.create');

        return view('schedules.form', $this->formData(new ShiftSchedule));
    }

    public function store(ScheduleRequest $request): RedirectResponse
    {
        $target = User::findOrFail($request->integer('user_id'));
        Gate::authorize('schedule.create', $target);

        ShiftSchedule::create([
            ...$request->validated(),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('schedules.index')->with('status', 'Jadwal berhasil disimpan.');
    }

    public function edit(ShiftSchedule $schedule): View
    {
        Gate::authorize('schedule.update', $schedule);

        return view('schedules.form', $this->formData($schedule));
    }

    public function update(ScheduleRequest $request, ShiftSchedule $schedule): RedirectResponse
    {
        Gate::authorize('schedule.update', $schedule);
        $schedule->update($request->validated());

        return redirect()->route('schedules.index')->with('status', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(ShiftSchedule $schedule): RedirectResponse
    {
        Gate::authorize('schedule.delete', $schedule);
        $schedule->delete();

        return redirect()->route('schedules.index')->with('status', 'Jadwal berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function formData(ShiftSchedule $schedule): array
    {
        $actor = auth()->user();
        $users = $actor->role === 'admin'
            ? User::query()->where('role', 'manager')->orderBy('name')->get()
            : User::query()->where('role', 'staf')->where('branch_id', $actor->branch_id)->orderBy('name')->get();

        return [
            'schedule' => $schedule,
            'users' => $users,
            'shifts' => Shift::query()->orderBy('name')->get(),
            'branches' => Branch::query()->orderBy('name')->get(),
        ];
    }
}
