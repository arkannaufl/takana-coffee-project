@extends('layouts.app')
@section('title', 'Ajukan Tukar Shift | Takana Coffee')
@section('content')
<div class="rounded-2xl border border-gray-200 bg-white p-5"><h3 class="mb-5 text-lg font-semibold">Ajukan Tukar Shift</h3><form method="POST" action="{{ route('shift-swaps.store') }}" class="space-y-5">@csrf
<x-ui.select id="requester_schedule_id" name="requester_schedule_id" label="Jadwal Saya" :options="$schedules->mapWithKeys(fn ($schedule) => [$schedule->id => $schedule->work_date->format('Y-m-d').' - '.$schedule->shift->name])->all()" required />
<x-ui.select id="target_schedule_id" name="target_schedule_id" label="Jadwal Rekan" :options="$targets->mapWithKeys(fn ($schedule) => [$schedule->id => $schedule->user->name.' - '.$schedule->work_date->format('Y-m-d').' - '.$schedule->shift->name])->all()" required />
<x-ui.form-input id="note" name="note" label="Catatan" value="{{ old('note') }}" />
<button class="rounded-lg bg-brand-300 px-4 py-2 text-sm text-white">Kirim</button></form></div>
@endsection
