@extends('layouts.app')

@section('title', 'Master Pengguna | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Master Pengguna'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Master Pengguna</h3>
            <div class="flex items-center gap-2">
                @can('create', App\Models\User::class)
                    <a href="{{ route('users.create') }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">
                        <svg class="mr-1 size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah Pengguna
                    </a>
                @endcan
                @can('viewAny', App\Models\User::class)
                    <a href="{{ route('exports.download', 'users') }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                        Export XLSX
                    </a>
                @endcan
            </div>
        </div>

        <form method="GET" action="{{ route('users.index') }}" class="mt-4 flex flex-wrap items-end gap-3">
            <div>
                <label for="role" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Peran</label>
                <select id="role" name="role" class="h-11 rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <option value="">Semua</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected(request('role') === $role)>{{ $role === 'manager' ? 'Manager' : 'Staf' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="branch_id" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Cabang</label>
                <select id="branch_id" name="branch_id" class="h-11 rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <option value="">Semua</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Filter</button>
        </form>

        @if ($users->isEmpty())
            <p class="mt-4 text-gray-500">Tidak ada pengguna.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Nama</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Email</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Peran</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Divisi</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Cabang</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Aktif</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                        @foreach ($users as $user)
                            <tr>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $user->name }}{{ $user->is_leader ? ' (Leader)' : '' }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $user->email }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $user->roleLabel() }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $user->division ?? '—' }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $user->branch?->name ?? '—' }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $user->is_active ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-2 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        @can('update', $user)
                                            <a href="{{ route('users.edit', $user) }}" class="text-sm text-brand-600 hover:underline">Ubah</a>
                                        @endcan
                                        @can('delete', $user)
                                            <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Hapus akun ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
