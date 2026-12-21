@extends('layouts.app')
@section('title', 'Rekap Presensi | Takana Coffee')
@section('content')
<div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6"><h3 class="text-lg font-semibold">Rekap Presensi</h3><div class="mt-4 overflow-x-auto"><table class="w-full"><thead><tr><th class="px-3 py-2 text-left">Tanggal</th><th class="px-3 py-2 text-left">Nama</th><th class="px-3 py-2 text-left">Cabang</th><th class="px-3 py-2 text-left">Status</th></tr></thead><tbody>@forelse ($attendances as $attendance)<tr><td class="px-3 py-2">{{ $attendance->work_date->format('Y-m-d') }}</td><td class="px-3 py-2">{{ $attendance->user->name }}</td><td class="px-3 py-2">{{ $attendance->branch->name }}</td><td class="px-3 py-2">{{ ucfirst($attendance->status) }}</td></tr>@empty<tr><td colspan="4" class="px-3 py-3 text-gray-500">Belum ada data presensi.</td></tr>@endforelse</tbody></table></div>{{ $attendances->links() }}</div>
@endsection
