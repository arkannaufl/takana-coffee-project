@extends('layouts.app')

@section('title', ($branch->exists ? 'Ubah' : 'Tambah') . ' Cabang | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Master Cabang', 'url' => route('branches.index')],
        ['label' => $branch->exists ? 'Ubah' : 'Tambah'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">
            {{ $branch->exists ? 'Ubah' : 'Tambah' }} Cabang
        </h3>

        <form method="POST" action="{{ $branch->exists ? route('branches.update', $branch) : route('branches.store') }}" class="space-y-6">
            @csrf
            @if ($branch->exists)
                @method('PUT')
            @endif

            <x-ui.form-input id="name" name="name" label="Nama" value="{{ old('name', $branch->name) }}" required />
            <x-ui.form-input id="address" name="address" label="Alamat" value="{{ old('address', $branch->address) }}" />
            <x-ui.form-input id="latitude" name="latitude" label="Latitude" type="number" step="0.000001" value="{{ old('latitude', $branch->latitude) }}" required />
            <x-ui.form-input id="longitude" name="longitude" label="Longitude" type="number" step="0.000001" value="{{ old('longitude', $branch->longitude) }}" required />
            <x-ui.form-input id="radius_m" name="radius_m" label="Radius (meter)" type="number" value="{{ old('radius_m', $branch->radius_m) }}" required />
            <x-ui.form-input id="is_active" name="is_active" label="Aktif" type="checkbox" :checked="old('is_active', $branch->is_active)" />

            <div class="flex items-center gap-4">
                <button type="submit" class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">
                    Simpan
                </button>
                <a href="{{ route('branches.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
            </div>
        </form>
    </div>
@endsection
