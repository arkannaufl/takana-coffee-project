@extends('layouts.app')
@section('title', 'Ajukan Cuti & Izin | Takana Coffee')
@section('content')
<div class="max-w-2xl rounded-2xl border border-gray-200 bg-white p-5 lg:p-6">
    <h1 class="text-lg font-semibold">Ajukan Cuti & Izin</h1>
    <div class="mt-3 rounded-xl border border-gray-200 bg-gray-50 p-4"><p class="text-xs text-gray-500">Saldo tahun berjalan</p><p class="mt-1 text-lg font-semibold">{{ $balance->remainingDays() }} hari</p><p class="text-xs text-gray-500">dari {{ $balance->quota_days }} hari</p></div>
    <form method="POST" action="{{ route('leaves.store') }}" enctype="multipart/form-data" class="mt-5 space-y-5">
        @csrf
        <x-ui.select id="type" name="type" label="Jenis pengajuan" :options="['cuti' => 'Cuti', 'izin' => 'Izin', 'sakit' => 'Sakit']" :value="old('type')" required />
        <div class="grid gap-5 sm:grid-cols-2"><x-ui.form-input id="start_date" name="start_date" type="date" label="Tanggal mulai" value="{{ old('start_date') }}" required /><x-ui.form-input id="end_date" name="end_date" type="date" label="Tanggal selesai" value="{{ old('end_date') }}" required /></div>
        <x-ui.form-input id="reason" name="reason" label="Alasan" value="{{ old('reason') }}" required />
        <div><label for="doctor_letter" class="mb-1.5 block text-sm font-medium">Surat dokter (opsional untuk sakit)</label><input id="doctor_letter" name="doctor_letter" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm" /><p class="mt-1 text-xs text-gray-500">JPG, JPEG, PNG, atau WEBP; maksimal 8 MB.</p>@error('doctor_letter')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
        <div class="flex gap-3"><a href="{{ route('leaves.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm">Batal</a><button class="rounded-lg bg-brand-300 px-4 py-2 text-sm text-white">Kirim pengajuan</button></div>
    </form>
</div>
@endsection
