@extends('layouts.app')
@section('title', 'Presensi | Takana Coffee')
@section('content')
<div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6"><h3 class="text-lg font-semibold">Presensi</h3>@if ($attendance)<p class="mt-4 text-sm">Presensi {{ $attendance->work_date->format('Y-m-d') }}: {{ ucfirst($attendance->status) }}</p>@else<a href="{{ route('attendance.check-in') }}" class="mt-4 inline-flex rounded-lg bg-brand-300 px-4 py-2 text-sm text-white">Check-in</a>@endif</div>
@endsection
