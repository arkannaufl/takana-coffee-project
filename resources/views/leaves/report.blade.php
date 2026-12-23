@extends('layouts.app')

@section('title', 'Rekap Cuti & Presensi | Takana Coffee')

@section('content')
    @php($columns = \App\Support\LeaveReportQuery::columns())

    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Rekap Cuti &amp; Presensi</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">Satu baris per pengguna dan tanggal, mencakup presensi serta cuti, izin, dan sakit.</p>
            </div>
            <x-ui.btn :href="route('exports.download', ['subject' => 'leave_report']).'?'.http_build_query(request()->query())" variant="secondary">
                Export XLSX
            </x-ui.btn>
        </div>

        <x-ui.card :padded="false">
            <form method="GET" class="grid grid-cols-1 gap-4 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Dari</span>
                    <input name="from" type="date" value="{{ request('from') }}"
                           class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Sampai</span>
                    <input name="to" type="date" value="{{ request('to') }}"
                           class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Status</span>
                    <select name="status" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua status</option>
                        @foreach (['hadir', 'terlambat', 'pulang_cepat', 'alpha', 'cuti', 'izin', 'sakit'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Cabang</span>
                    <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua cabang</option>
                        @foreach (\App\Models\Branch::query()->orderBy('name')->get() as $branch)
                            <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Pengguna</span>
                    <select name="user_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua pengguna</option>
                        @foreach (\App\Models\User::query()->orderBy('name')->get() as $user)
                            <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="flex items-center gap-4">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('leaves.report') }}" class="whitespace-nowrap text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                </div>
            </form>

            @if ($rows->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Belum ada data rekap" description="Ubah rentang tanggal atau filter untuk melihat data." />
                </div>
            @else
                <x-ui.table :headers="array_keys($columns)">
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($columns as $header => $column)
                                @php($value = $column($row))
                                <td class="table-td">
                                    @if (str_starts_with($value, 'http'))
                                        <a href="{{ $value }}" class="text-brand-700 hover:underline dark:text-brand-300">Lihat</a>
                                    @elseif ($header === 'Status' && $row->leave_request_id && \Illuminate\Support\Facades\Gate::allows('leave.view', $row->leaveRequest))
                                        <a href="{{ route('leaves.show', $row->leaveRequest) }}" class="text-brand-700 hover:underline dark:text-brand-300">{{ $value }}</a>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="border-t border-coffee-200 p-5 dark:border-gray-800">
                    <x-ui.pagination :paginator="$rows" />
                </div>
            @endif
        </x-ui.card>
    </section>
@endsection
