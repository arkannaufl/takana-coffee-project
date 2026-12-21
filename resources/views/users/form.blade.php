@extends('layouts.app')

@section('title', ($user->exists ? 'Ubah' : 'Tambah') . ' Pengguna | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Master Pengguna', 'url' => route('users.index')],
        ['label' => $user->exists ? 'Ubah' : 'Tambah'],
    ]])

    @php
        // Peran efektif: saat edit dipakai peran target, saat create peran yang boleh dibuat aktor.
        $effectiveRole = $user->exists ? $user->role : ($roles[0] ?? null);
        $roleSelectable = ! $user->exists || in_array($effectiveRole, $roles, true);
        $roleOptions = $user->exists
            ? array_values(array_intersect($roles, [$effectiveRole]))
            : $roles;
        $showDivision = $effectiveRole === 'manager';
        $showStaffFields = $effectiveRole === 'staf';
    @endphp

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">
            {{ $user->exists ? 'Ubah' : 'Tambah' }} Pengguna
        </h3>

        <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="space-y-6">
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif

            <x-ui.form-input id="name" name="name" label="Nama" value="{{ old('name', $user->name) }}" required />
            <x-ui.form-input id="email" name="email" label="Email" type="email" value="{{ old('email', $user->email) }}" required />
            <x-ui.form-input id="phone" name="phone" label="Telepon" value="{{ old('phone', $user->phone) }}" required />
            <x-ui.form-input id="password" name="password" label="Kata Sandi" type="password" :required="! $user->exists" placeholder="{{ $user->exists ? 'Kosongkan bila tidak diubah' : '' }}" with-password-toggle />

            <div>
                <label for="role" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Peran <span class="text-red-500">*</span></label>
                @if (! $roleSelectable)
                    <p class="flex h-11 items-center rounded-lg bg-gray-100 px-4 text-sm text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ \App\Enums\Role::tryFrom((string) $effectiveRole)?->label() ?? $effectiveRole }}
                    </p>
                @elseif (count($roleOptions) > 1)
                    <select id="role" name="role" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        @foreach ($roleOptions as $role)
                            <option value="{{ $role }}" @selected(old('role', $effectiveRole) === $role)>{{ \App\Enums\Role::tryFrom($role)?->label() ?? $role }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="hidden" name="role" value="{{ $effectiveRole }}">
                    <p class="flex h-11 items-center rounded-lg bg-gray-100 px-4 text-sm text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ \App\Enums\Role::tryFrom((string) $effectiveRole)?->label() ?? $effectiveRole }}
                    </p>
                @endif
            </div>

            @if ($showDivision)
                <div>
                    <label for="division" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Divisi</label>
                    <select id="division" name="division" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">—</option>
                        @foreach ($divisions as $division)
                            <option value="{{ $division->value }}" @selected(old('division', $user->division) === $division->value)>{{ $division->label() }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($showStaffFields)
                <div>
                    <label for="branch_id" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Cabang</label>
                    <select id="branch_id" name="branch_id" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">—</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id', $user->branch_id) === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <span class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Menu Staf</span>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($menus as $menu)
                            <label class="inline-flex items-center gap-2 text-sm text-gray-800 dark:text-gray-200">
                                <input type="checkbox" name="staff_menus[]" value="{{ $menu->value }}"
                                       @checked(in_array($menu->value, old('staff_menus', $user->staff_menus ?? []), true))
                                       class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                                {{ $menu->label() }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <x-ui.form-input id="is_leader" name="is_leader" label="Leader cabang" type="checkbox" :checked="old('is_leader', $user->is_leader)" />
            @endif

            <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $user->is_active ?? true)" />

            <div class="flex items-center gap-4">
                <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">
                    Simpan
                </button>
                <a href="{{ route('users.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
            </div>
        </form>
    </div>
@endsection
