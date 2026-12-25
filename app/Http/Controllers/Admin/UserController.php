<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Division;
use App\Enums\StaffMenu;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Branch;
use App\Models\User;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $actor = $request->user();
        $roles = $this->creatableRoles($actor);

        $users = User::query()
            ->with('branch')
            ->when($actor->role === 'manager', fn ($q) => $q->where('role', 'staf'))
            ->when($request->filled('role') && in_array((string) $request->string('role'), $roles, true), fn ($q) => $q->where('role', $request->string('role')))
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when(trim((string) $request->input('q', '')) !== '', function ($q) use ($request): void {
                $cari = '%'.trim((string) $request->input('q')).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $cari)->orWhere('email', 'like', $cari));
            })
            ->orderBy('name')
            ->paginate(PerPage::resolve())->withQueryString();

        return view('users.index', [
            'users' => $users,
            'branches' => Branch::query()->orderBy('name')->get(),
            'divisions' => Division::cases(),
            'menus' => StaffMenu::cases(),
            'roles' => $roles,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.form', [
            'user' => new User,
            'branches' => Branch::query()->orderBy('name')->get(),
            'divisions' => Division::cases(),
            'menus' => StaffMenu::cases(),
            'roles' => $this->creatableRoles(auth()->user()),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create($this->payload($request));

        return redirect()->route('users.index')->with('status', 'Pengguna berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.form', [
            'user' => $user,
            'branches' => Branch::query()->orderBy('name')->get(),
            'divisions' => Division::cases(),
            'menus' => StaffMenu::cases(),
            'roles' => $this->creatableRoles(auth()->user()),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $user->update($this->payload($request, updating: true));

        return redirect()->route('users.index')->with('status', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->is($user)) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        Gate::authorize('delete', $user);

        $user->delete();

        return redirect()->route('users.index')->with('status', 'Pengguna berhasil dihapus.');
    }

    /**
     * Hapus beberapa pengguna sekaligus. Akun sendiri dan akun yang masih
     * terhubung data transaksi dilewati.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $users = User::query()->whereIn('id', $data['ids'])->get();

        // Akun sendiri tidak pernah ikut dihapus; saring dulu supaya policy tidak menolak seluruh aksi.
        $dilewati = $users->filter(fn (User $user) => $request->user()?->is($user))->count();
        $users = $users->reject(fn (User $user) => $request->user()?->is($user));

        foreach ($users as $user) {
            Gate::authorize('delete', $user);
        }

        $terhapus = 0;

        foreach ($users as $user) {
            try {
                $user->delete();
                $terhapus++;
            } catch (\Throwable) {
                $dilewati++;
            }
        }

        return redirect()->route('users.index')
            ->with('status', $terhapus.' pengguna dihapus.')
            ->with('bulk_dilewati', $dilewati ? $dilewati.' pengguna dilewati (akun sendiri atau masih terhubung data).' : null);
    }

    /**
     * Determine which roles the actor can assign/create.
     * Admin → ['manager']; Ops → ['staf'];
     */
    private function creatableRoles(User $actor): array
    {
        return $actor->role === 'admin' ? ['manager'] : ['staf'];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(UserRequest $request, bool $updating = false): array
    {
        $data = $request->validated();

        if ($updating && blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $role = $data['role'] ?? null;

        if ($role === 'manager') {
            $data['branch_id'] = null;
            $data['staff_menus'] = [];
            $data['is_leader'] = false;
        } elseif ($role === 'staf') {
            $data['division'] = null;
            $data['staff_menus'] = $request->input('staff_menus', []);
            $data['is_leader'] = $request->boolean('is_leader');
        }

        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        } elseif (! $updating) {
            $data['is_active'] = true;
        }

        return $data;
    }
}
