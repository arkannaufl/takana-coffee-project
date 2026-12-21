@extends('layouts.app')
@section('title', 'Tukar Shift | Takana Coffee')
@section('content')
<div class="rounded-2xl border border-gray-200 bg-white p-5">
    <div class="flex items-center justify-between"><h3 class="text-lg font-semibold">Tukar Shift</h3><a href="{{ route('shift-swaps.create') }}" class="rounded-lg bg-brand-300 px-3 py-2 text-sm text-white">Ajukan Tukar Shift</a></div>
    <div class="mt-4 overflow-x-auto"><table class="w-full"><thead><tr><th class="px-3 py-2 text-left">Pemohon</th><th class="px-3 py-2 text-left">Target</th><th class="px-3 py-2 text-left">Status</th><th class="px-3 py-2">Aksi</th></tr></thead><tbody>
    @forelse ($requests as $request)
        <tr><td class="px-3 py-2">{{ $request->requesterSchedule->user->name }}</td><td class="px-3 py-2">{{ $request->targetSchedule->user->name }}</td><td class="px-3 py-2">{{ ucfirst($request->status) }}</td><td class="px-3 py-2">@if ($request->status === 'menunggu')<form method="POST" action="{{ route('shift-swaps.destroy', $request) }}">@csrf @method('DELETE')<button class="text-red-600">Batalkan</button></form>@endif</td></tr>
    @empty <tr><td colspan="4" class="px-3 py-3 text-gray-500">Belum ada pengajuan.</td></tr>@endforelse
    </tbody></table></div>
</div>
@endsection
