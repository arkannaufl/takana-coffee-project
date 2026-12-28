@extends('layouts.app')
@section('title', 'Presensi | Takana Coffee')

@section('content')
    @include('partials.attendance.panel', [
        'schedule' => $schedule,
        'attendance' => $attendance,
        'branch' => $branch,
        'startsAt' => $startsAt,
        'opensAt' => $opensAt,
        'windowOpen' => $windowOpen,
        'isLate' => $isLate,
        'lateLimitAt' => $lateLimitAt,
        'openAttendance' => $openAttendance,
        'mode' => 'index',
    ])

    @can('attendance.report')
        <div class="mt-5 flex justify-end">
            <x-ui.btn :href="route('attendance.report')" variant="secondary">{{ __('ui.attendance.historyTitle') }}</x-ui.btn>
        </div>
    @endcan
@endsection
