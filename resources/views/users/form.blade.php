@extends('layouts.app')

@section('title', ($user->exists ? 'Ubah' : 'Tambah') . ' Pengguna | Takana Coffee')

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

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $user->exists ? 'Ubah' : 'Tambah' }} Pengguna</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Menu staf menentukan halaman yang boleh dibuka staf di luar menu umum.</p>
        </div>

        @include('partials.flash')

        <x-ui.card>
            <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($user->exists)
                    @method('PUT')
                @endif

                <x-ui.form-input id="name" name="name" label="Nama" :value="old('name', $user->name)" :required="true" />
                <x-ui.form-input id="email" name="email" label="Email" type="email" :value="old('email', $user->email)" :required="true" />
                <x-ui.form-input id="phone" name="phone" label="Telepon" :value="old('phone', $user->phone)" :required="true" />
                <x-ui.form-input id="password" name="password" label="Kata sandi" type="password" :required="! $user->exists"
                                 :placeholder="$user->exists ? 'Kosongkan bila tidak diubah' : ''" with-password-toggle />

                <div>
                    <span class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Peran</span>
                    @if (! $roleSelectable)
                        <p class="flex h-11 items-center rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            {{ \App\Enums\Role::tryFrom((string) $effectiveRole)?->label() ?? $effectiveRole }}
                        </p>
                    @elseif (count($roleOptions) > 1)
                        <select id="role" name="role" required
                                class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            @foreach ($roleOptions as $role)
                                <option value="{{ $role }}" @selected(old('role', $effectiveRole) === $role)>{{ \App\Enums\Role::tryFrom($role)?->label() ?? $role }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="hidden" name="role" value="{{ $effectiveRole }}">
                        <p class="flex h-11 items-center rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            {{ \App\Enums\Role::tryFrom((string) $effectiveRole)?->label() ?? $effectiveRole }}
                        </p>
                    @endif
                </div>

                @if ($showDivision)
                    <x-ui.select id="division" name="division" label="Divisi"
                                 :options="collect($divisions)->mapWithKeys(fn ($division) => [$division->value => $division->label()])->all()"
                                 :selected="old('division', $user->division)" />
                @endif

                @if ($showStaffFields)
                    <x-ui.select id="branch_id" name="branch_id" label="Cabang" :options="['' => '—'] + $branches->pluck('name', 'id')->all()"
                                 :selected="old('branch_id', $user->branch_id)" />

                    <div>
                        <span class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Menu Staf</span>
                        <div class="grid gap-2 rounded-xl border border-coffee-200 p-4 sm:grid-cols-2 dark:border-gray-700">
                            @foreach ($menus as $menu)
                                <label class="inline-flex min-h-11 items-center gap-3 text-sm text-gray-700 dark:text-gray-300">
                                    <input type="checkbox" name="staff_menus[]" value="{{ $menu->value }}"
                                           @checked(in_array($menu->value, old('staff_menus', $user->staff_menus ?? []), true))
                                           class="size-4 rounded border-coffee-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700">
                                    {{ $menu->label() }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <x-ui.form-input id="is_leader" name="is_leader" label="Leader cabang" type="checkbox" :checked="old('is_leader', $user->is_leader)" />
                @endif

                <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $user->is_active ?? true)" />

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Simpan</button>
                    <a href="{{ route('users.index') }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">Batal</a>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
