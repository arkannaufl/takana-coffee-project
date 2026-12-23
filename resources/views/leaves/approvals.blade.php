@extends('layouts.app')
@section('title', 'Persetujuan Cuti | Takana Coffee')
@section('content')
<div class="space-y-5">
    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6">
        <h1 class="text-lg font-semibold">Persetujuan Cuti & Izin</h1>
        <p class="mt-1 text-sm text-gray-500">Pengajuan berstatus menunggu. Setujui atau tolak dari halaman detail.</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Pemohon</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Hari</th>
                        <th class="px-4 py-3">Alasan</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($leaveRequests as $leaveRequest)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $leaveRequest->user->name }}</p>
                                <p class="text-xs text-gray-500">{{ $leaveRequest->user->branch?->name ?? 'Tanpa cabang' }}</p>
                            </td>
                            <td class="px-4 py-3">{{ ucfirst($leaveRequest->type->value) }}</td>
                            <td class="px-4 py-3">{{ $leaveRequest->start_date->format('d/m/Y') }} – {{ $leaveRequest->end_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">{{ $leaveRequest->days_count }}</td>
                            <td class="px-4 py-3">{{ \Illuminate\Support\Str::limit($leaveRequest->reason, 60) }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('leaves.show', $leaveRequest) }}" class="rounded-lg bg-brand-300 px-3 py-1.5 text-xs text-white">Setujui</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">Tidak ada pengajuan menunggu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $leaveRequests->links() }}</div>
</div>
@endsection
