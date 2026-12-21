@extends('layouts.app')
@section('title', 'Cuti & Izin | Takana Coffee')
@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between lg:p-6">
        <div><h1 class="text-lg font-semibold">Cuti & Izin</h1><p class="mt-1 text-sm text-gray-500">Daftar pengajuan cuti, izin, dan sakit.</p></div>
        @can('leave.create')<a href="{{ route('leaves.create') }}" class="inline-flex rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white">Ajukan</a>@endcan
    </div>
    @if (session('status'))<div class="rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>@endif
    <div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs text-gray-500">Saldo tahun berjalan</p><p class="mt-1 text-lg font-semibold">{{ $balance->remainingDays() }} hari</p><p class="text-xs text-gray-500">dari {{ $balance->quota_days }} hari</p></div>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white">
        <table class="min-w-full text-left text-sm"><thead class="border-b border-gray-200 text-xs uppercase text-gray-500"><tr><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Hari</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr></thead><tbody>
        @forelse ($leaveRequests as $leave)
            <tr class="border-b border-gray-100"><td class="px-4 py-3">{{ ucfirst($leave->type->value) }}</td><td class="px-4 py-3">{{ $leave->start_date->format('d/m/Y') }} – {{ $leave->end_date->format('d/m/Y') }}</td><td class="px-4 py-3">{{ $leave->days_count }}</td><td class="px-4 py-3">{{ ucfirst($leave->status->value) }}</td><td class="px-4 py-3">@if ($leave->attachment)<a href="{{ $leave->attachment->url() }}" class="mr-3 text-brand-700">Surat dokter</a>@endif @if ($leave->status->value === 'menunggu')<form method="POST" action="{{ route('leaves.cancel', $leave) }}" class="inline">@csrf @method('DELETE')<button class="text-red-600">Batal</button></form>@endif</td></tr>
        @empty
            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada pengajuan.</td></tr>
        @endforelse
        </tbody></table>
    </div>
    {{ $leaveRequests->links() }}
</div>
@endsection
