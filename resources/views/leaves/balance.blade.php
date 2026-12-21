@extends('layouts.app')
@section('title', 'Saldo Cuti | Takana Coffee')
@section('content')
<div class="max-w-2xl space-y-5">
    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6"><h1 class="text-lg font-semibold">Saldo Cuti {{ $year }}</h1><p class="mt-1 text-sm text-gray-500">{{ $target->name }}</p></div>
    @if (session('status'))<div class="rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>@endif
    <div class="grid gap-4 sm:grid-cols-3"><div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs text-gray-500">Kuota</p><p class="mt-1 text-2xl font-semibold">{{ $balance->quota_days }} hari</p></div><div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs text-gray-500">Terpakai</p><p class="mt-1 text-2xl font-semibold">{{ $balance->used_days }} hari</p></div><div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs text-gray-500">Sisa</p><p class="mt-1 text-2xl font-semibold">{{ $balance->remainingDays() }} hari</p></div></div>
    @can('leave.balance.update')<form method="POST" action="{{ route('leaves.balance.update', $target) }}" class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6">@csrf @method('PUT')<h2 class="font-semibold">Ubah kuota</h2><div class="mt-4 grid gap-4 sm:grid-cols-2"><x-ui.form-input id="year" name="year" type="number" label="Tahun" value="{{ $year }}" required /><x-ui.form-input id="quota_days" name="quota_days" type="number" min="1" label="Kuota hari" value="{{ $balance->quota_days }}" required /></div><button class="mt-4 rounded-lg bg-brand-300 px-4 py-2 text-sm text-white">Simpan kuota</button></form>@endcan
</div>
@endsection
