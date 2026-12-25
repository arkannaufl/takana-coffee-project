@extends('layouts.app')

@section('title', 'Master Pengguna | Takana Coffee')

@php
    $roleTone = ['admin' => 'brand', 'manager' => 'amber', 'staf' => 'gray', 'admin_compro' => 'green'];
    $roleShort = ['admin' => 'Admin', 'manager' => 'Manager', 'staf' => 'Staf', 'admin_compro' => 'Compro'];
@endphp

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Master Pengguna</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Admin membuat manager; manager operasional membuat staf cabang beserta menu stafnya.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.stat-inline :count="$users->total()" label="pengguna terdaftar" icon="user" />
                @can('viewAny', App\Models\User::class)
                    <x-ui.btn :href="route('exports.download', 'users')" variant="secondary">Export XLSX</x-ui.btn>
                @endcan
                @can('create', App\Models\User::class)
                    <x-ui.btn type="button" data-modal-open="pengguna-modal" data-url="{{ route('users.store') }}" data-title="Tambah Pengguna">Tambah Pengguna</x-ui.btn>
                @endcan
            </div>
        </div>

        <x-ui.card :padded="false">
            <form method="GET" action="{{ route('users.index') }}" data-filter="users"
                  class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 xl:grid-cols-6 xl:items-end sm:p-6">
                <x-ui.form-input id="q" name="q" label="Cari" :value="request('q')" placeholder="Nama atau email" />
                <x-ui.select id="role" name="role" label="Peran" :options="['' => 'Semua'] + collect($roles)->mapWithKeys(fn ($role) => [$role => $role === 'manager' ? 'Manager' : 'Staf'])->all()"
                             :selected="request('role')" />
                <x-ui.select id="branch_id" name="branch_id" label="Cabang" :options="['' => 'Semua'] + $branches->pluck('name', 'id')->all()"
                             :selected="request('branch_id')" />
                <div class="flex items-center gap-4 sm:col-span-2 xl:col-span-2">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('users.index') }}" class="whitespace-nowrap text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                </div>
            </form>

            @if ($users->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Tidak ada pengguna." description="Ubah filter peran atau cabang." />
                </div>
            @else
                @php
                    $bisaHapus = $users->isNotEmpty() && auth()->user()?->can('delete', $users->first());
                @endphp
                <x-ui.table :selectable="$bisaHapus" :headers="['Nama', ['label' => 'Email', 'mobile' => false], 'Peran', ['label' => 'Cabang', 'mobile' => false], ['label' => 'Aksi', 'align' => 'right']]">
                    @foreach ($users as $user)
                        <tr data-user-row="{{ $user->id }}">
                            <td class="table-td w-10 pr-0">
                                <input type="checkbox" name="ids[]" value="{{ $user->id }}" form="bulk-hapus-users" data-bulk-item aria-label="Pilih baris"
                                       class="size-4 rounded border-coffee-300 text-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-900">
                            </td>
                            <td class="table-td">
                                <span class="block max-w-[110px] truncate sm:max-w-[170px] font-medium text-gray-800 dark:text-white/90" title="{{ $user->name }}">{{ $user->name }}</span>
                                @if ($user->division)
                                    <span class="mt-1 block text-xs text-gray-600 dark:text-gray-400">{{ ucfirst($user->division) }}</span>
                                @endif
                                <span class="mt-1 flex flex-wrap items-center gap-1.5">
                                    @if ($user->is_leader)
                                        <x-ui.badge tone="amber">Leader</x-ui.badge>
                                    @endif
                                    @unless ($user->is_active)
                                        <x-ui.badge tone="gray">Nonaktif</x-ui.badge>
                                    @endunless
                                </span>
                            </td>
                            <td class="table-td hidden text-sm sm:table-cell">
                                <span class="block max-w-[150px] truncate" title="{{ $user->email }}">{{ $user->email }}</span>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                <span class="sm:hidden"><x-ui.badge :tone="$roleTone[$user->role] ?? 'gray'">{{ $roleShort[$user->role] ?? $user->roleLabel() }}</x-ui.badge></span>
                                <span class="hidden sm:inline-flex"><x-ui.badge :tone="$roleTone[$user->role] ?? 'gray'">{{ $user->roleLabel() }}</x-ui.badge></span>
                            </td>
                            <td class="table-td hidden text-sm sm:table-cell">{{ $user->branch?->name ?? '—' }}</td>
                            <td class="table-td whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    @can('update', $user)
                                        <x-ui.icon-action icon="edit" label="Ubah pengguna {{ $user->name }}"
                                                          data-modal-open="pengguna-modal"
                                                          data-url="{{ route('users.update', $user) }}"
                                                          data-method="PUT"
                                                          data-title="Ubah Pengguna"
                                                          data-fields="{{ json_encode([
                                                              'name' => $user->name,
                                                              'email' => $user->email,
                                                              'phone' => $user->phone,
                                                              'role' => $user->role,
                                                              'division' => $user->division,
                                                              'branch_id' => $user->branch_id,
                                                              'staff_menus' => $user->staff_menus ?? [],
                                                              'is_leader' => (bool) $user->is_leader,
                                                              'is_active' => (bool) $user->is_active,
                                                          ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}" />
                                    @endcan
                                    @can('delete', $user)
                                        <x-ui.icon-action icon="trash" tone="danger" label="Hapus pengguna {{ $user->name }}"
                                                          data-modal-open="hapus-modal"
                                                          data-hapus="{{ route('users.destroy', $user) }}"
                                                          data-name="{{ $user->name }}" />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
                @if ($bisaHapus)
<div class="flex items-center justify-end gap-2 border-t border-coffee-200 px-5 py-3 dark:border-gray-800">
                    <x-ui.btn type="submit" form="bulk-hapus-users" data-bulk-submit disabled variant="secondary">
                        Hapus terpilih (<span data-bulk-count>0</span>)
                    </x-ui.btn>
                </div>
                <form id="bulk-hapus-users" method="POST" action="{{ route('users.bulk-destroy') }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
                @endif

                <x-ui.pagination :paginator="$users" />
            @endif
        </x-ui.card>
    </section>

    @php
        // Modal hapus hanya dirender bila aktor memang boleh menghapus salah satu baris.
        $adaHapus = $users->contains(fn ($baris) => auth()->user()->can('delete', $baris));
    @endphp

    @can('create', App\Models\User::class)
        <x-ui.form-modal id="pengguna-modal" title="Tambah Pengguna" description="Menu staf menentukan halaman yang boleh dibuka staf di luar menu umum."
                         :action="route('users.store')" :auto-open="$errors->any()">
            @include('users._fields', ['user' => new App\Models\User])
        </x-ui.form-modal>
    @endcan

    @if ($adaHapus)
        <x-ui.delete-modal id="hapus-modal" title="Hapus akun ini?" description="Akun yang dihapus tidak dapat dikembalikan." />
    @endif
@endsection
