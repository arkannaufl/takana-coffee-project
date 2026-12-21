@extends('layouts.app')
@section('title', 'Rekap Cuti & Presensi | Takana Coffee')
@section('content')
    @php($columns = \App\Support\LeaveReportQuery::columns())
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold">Rekap Cuti &amp; Presensi</h1>
            <p class="mt-1 text-sm text-gray-500">Satu baris per pengguna dan tanggal, mencakup presensi serta cuti, izin, dan sakit.</p>
        </div>
        <a href="{{ route('exports.download', ['subject' => 'leave_report']) }}?{{ http_build_query(request()->query()) }}"
           class="rounded-lg bg-brand-300 px-3 py-2 text-sm text-white">Export XLSX</a>
    </div>

    <form method="GET" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <input name="from" type="date" value="{{ request('from') }}" class="rounded-lg border px-3 py-2">
        <input name="to" type="date" value="{{ request('to') }}" class="rounded-lg border px-3 py-2">
        <select name="status" class="rounded-lg border px-3 py-2">
            <option value="">Semua status</option>
            @foreach (['hadir', 'terlambat', 'pulang_cepat', 'alpha', 'cuti', 'izin', 'sakit'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <select name="branch_id" class="rounded-lg border px-3 py-2">
            <option value="">Semua cabang</option>
            @foreach (\App\Models\Branch::query()->orderBy('name')->get() as $branch)
                <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
        <select name="user_id" class="rounded-lg border px-3 py-2">
            <option value="">Semua pengguna</option>
            @foreach (\App\Models\User::query()->orderBy('name')->get() as $user)
                <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-brand-300 px-3 py-2 text-sm text-white">Filter</button>
    </form>

    <div class="mt-4 overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr>
                    @foreach (array_keys($columns) as $header)
                        <th class="px-3 py-2 text-left">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($columns as $header => $column)
                            @php($value = $column($row))
                            <td class="px-3 py-2">
                                @if (str_starts_with($value, 'http'))
                                    <a href="{{ $value }}" class="text-brand-700">Lihat</a>
                                @elseif ($header === 'Status' && $row->leave_request_id && \Illuminate\Support\Facades\Gate::allows('leave.view', $row->leaveRequest))
                                    <a href="{{ route('leaves.show', $row->leaveRequest) }}" class="text-brand-700">{{ $value }}</a>
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) }}" class="px-3 py-3 text-gray-500">Belum ada data rekap.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $rows->links() }}
@endsection
