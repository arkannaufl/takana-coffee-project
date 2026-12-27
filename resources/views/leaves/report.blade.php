@extends('layouts.app')

@section('title', 'Rekap Cuti & Presensi | Takana Coffee')

@section('content')
    @php($columns = \App\Support\LeaveReportQuery::columns())

    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Rekap Cuti &amp; Presensi</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Satu baris per pengguna dan tanggal, mencakup presensi serta cuti, izin, dan sakit.</p>
            </div>
            <x-ui.export-excel :href="route('exports.download', ['subject' => 'leave_report']).'?'.http_build_query(request()->query())" variant="secondary" />
        </div>

        <x-ui.card :padded="false">
            <form method="GET" class="grid grid-cols-1 gap-4 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Dari</span>
                    <div class="relative">
                        <svg class="pointer-events-none absolute inset-y-0 start-3 my-auto z-10 size-5 text-gray-500 dark:text-gray-400"
                             viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path fill-rule="evenodd" clip-rule="evenodd" fill="currentColor"
                                  d="M8 2a.75.75 0 01.75.75v1h6.5v-1a.75.75 0 011.5 0v1h1.75A2.25 2.25 0 0120.75 6v13a2.25 2.25 0 01-2.25 2.25h-13A2.25 2.25 0 013.25 19V6A2.25 2.25 0 015.5 3.75h1.75v-1A.75.75 0 018 2zm0 3.25H5.5a.75.75 0 00-.75.75v2.25h14.5V6a.75.75 0 00-.75-.75H8zm11.25 4.5H4.75V19c0 .414.336.75.75.75h13a.75.75 0 00.75-.75V9.75z" />
                        </svg>
                        <input name="from" type="date" value="{{ request('from') }}"
                               class="h-11 w-full cursor-pointer rounded-lg border border-coffee-200 bg-coffee-50 ps-9 pe-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    </div>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Sampai</span>
                    <div class="relative">
                        <svg class="pointer-events-none absolute inset-y-0 start-3 my-auto z-10 size-5 text-gray-500 dark:text-gray-400"
                             viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path fill-rule="evenodd" clip-rule="evenodd" fill="currentColor"
                                  d="M8 2a.75.75 0 01.75.75v1h6.5v-1a.75.75 0 011.5 0v1h1.75A2.25 2.25 0 0120.75 6v13a2.25 2.25 0 01-2.25 2.25h-13A2.25 2.25 0 013.25 19V6A2.25 2.25 0 015.5 3.75h1.75v-1A.75.75 0 018 2zm0 3.25H5.5a.75.75 0 00-.75.75v2.25h14.5V6a.75.75 0 00-.75-.75H8zm11.25 4.5H4.75V19c0 .414.336.75.75.75h13a.75.75 0 00.75-.75V9.75z" />
                        </svg>
                        <input name="to" type="date" value="{{ request('to') }}"
                               class="h-11 w-full cursor-pointer rounded-lg border border-coffee-200 bg-coffee-50 ps-9 pe-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    </div>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Status</span>
                    <select name="status" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua status</option>
                        @foreach (['hadir', 'terlambat', 'pulang_cepat', 'alpha', 'cuti', 'izin', 'sakit'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Cabang</span>
                    <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua cabang</option>
                        @foreach (\App\Models\Branch::query()->orderBy('name')->get() as $branch)
                            <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Pengguna</span>
                    <select name="user_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua pengguna</option>
                        @foreach (\App\Models\User::query()->orderBy('name')->get() as $user)
                            <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="flex items-center gap-4">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('leaves.report') }}" class="-my-2 inline-flex items-center whitespace-nowrap py-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                </div>
            </form>

            @if ($rows->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="kalender" title="Belum ada data rekap" description="Ubah rentang tanggal atau filter untuk melihat data." />
                </div>
            @else
                <x-ui.table :headers="array_keys($columns)">
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($columns as $header => $column)
                                @php($value = $column($row))
                                <td class="table-td">
                                    @if (str_starts_with($value, 'http'))
                                        <a href="{{ $value }}" class="-my-2 inline-flex items-center py-2 text-brand-700 hover:underline dark:text-brand-300">Lihat</a>
                                    @elseif ($header === 'Status' && $row->leave_request_id && \Illuminate\Support\Facades\Gate::allows('leave.view', $row->leaveRequest))
                                        <a href="{{ route('leaves.show', $row->leaveRequest) }}" class="-my-2 inline-flex items-center py-2 text-brand-700 hover:underline dark:text-brand-300">{{ $value }}</a>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$rows" />
            @endif
        </x-ui.card>
    </section>
@endsection
