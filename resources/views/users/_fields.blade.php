@php
    // Peran efektif: saat ubah dipakai peran target, saat tambah peran default aktor.
    $effectiveRole = $user->exists ? $user->role : ($roles[0] ?? null);
    // Peran tidak boleh diubah bila peran target di luar wewenang aktor (mis. admin ubah diri sendiri).
    $roleSelectable = ! $user->exists || in_array($effectiveRole, $roles, true);
    $roleOptions = $roleSelectable ? $roles : [];
    $roleFixed = count($roleOptions) < 2;
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-ui.form-input id="name" name="name" label="Nama" :value="old('name', $user->name)" :required="true" />
    </div>
    <x-ui.form-input id="email" name="email" label="Email" type="email" :value="old('email', $user->email)" :required="true" />
    <x-ui.form-input id="phone" name="phone" label="Telepon" :value="old('phone', $user->phone)" :required="true" />
    <div class="sm:col-span-2">
        <x-ui.form-input id="password" name="password" label="Kata sandi" type="password" :required="! $user->exists"
                         :placeholder="$user->exists ? 'Kosongkan bila tidak diubah' : ''" with-password-toggle />
    </div>

    <div class="sm:col-span-2">
        <span class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Peran</span>
        @if (! $roleSelectable)
            <p class="flex h-11 items-center rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                {{ \App\Enums\Role::tryFrom((string) $effectiveRole)?->label() ?? $effectiveRole }}
            </p>
        @elseif ($roleFixed)
            <input type="hidden" name="role" value="{{ $roleOptions[0] }}">
            <p class="flex h-11 items-center rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                {{ \App\Enums\Role::tryFrom((string) $roleOptions[0])?->label() ?? $roleOptions[0] }}
            </p>
        @else
            <select id="role" name="role" required data-role-switch
                    class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                @foreach ($roleOptions as $role)
                    <option value="{{ $role }}" @selected(old('role', $effectiveRole) === $role)>{{ \App\Enums\Role::tryFrom($role)?->label() ?? $role }}</option>
                @endforeach
            </select>
        @endif
    </div>

    @if ($effectiveRole === 'manager')
    <div class="sm:col-span-2">
        <x-ui.select id="division" name="division" label="Divisi"
                     :options="collect($divisions)->mapWithKeys(fn ($division) => [$division->value => $division->label()])->all()"
                     :selected="old('division', $user->division)" />
    </div>
    @endif

    @if ($effectiveRole === 'staf')
    <div class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <x-ui.select id="branch_id" name="branch_id" label="Cabang"
                         :options="['' => '—'] + $branches->pluck('name', 'id')->all()"
                         :selected="old('branch_id', $user->branch_id)" />
        </div>

        <div class="sm:col-span-2">
            <span class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Menu Staf</span>
            <div class="grid gap-2 rounded-xl border border-coffee-200 p-4 sm:grid-cols-2 dark:border-gray-700">
                @foreach ($menus as $menu)
                    <label class="inline-flex min-h-11 items-center gap-3 text-sm text-gray-700 dark:text-gray-300">
                        <input type="checkbox" name="staff_menus[]" value="{{ $menu->value }}"
                               @checked(in_array($menu->value, old('staff_menus', $user->staff_menus ?? []), true))
                               class="size-4 rounded border-coffee-300 accent-brand-600 focus:ring-brand-500 dark:border-gray-700">
                        {{ $menu->label() }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="sm:col-span-2">
            <x-ui.form-input id="is_leader" name="is_leader" label="Leader cabang" type="checkbox" :checked="old('is_leader', $user->is_leader)" />
        </div>
    </div>
    @endif

    <div class="sm:col-span-2">
        <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $user->is_active ?? true)" />
    </div>
</div>
