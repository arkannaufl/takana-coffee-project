@extends('layouts.app')

@section('title', 'Detail Penilaian | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Penilaian Karyawan', 'url' => auth()->user()->role === 'staf' ? route('staff.evaluations.index') : null],
        ['label' => 'Detail'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        @if (session('status'))
            <p class="mb-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $evaluation->subject?->name ?? '-' }}</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $evaluation->subject?->branch?->name ?? '-' }} &middot; {{ $evaluation->periodLabel() }} &middot; Dinilai oleh {{ $evaluation->evaluator?->name ?? '-' }}
                </p>
            </div>
            <div class="text-right">
                <p class="text-sm text-gray-500 dark:text-gray-400">Rata-rata</p>
                <p class="text-3xl font-semibold text-gray-800 dark:text-white/90">{{ number_format($evaluation->total_score, 2) }}</p>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full table-auto border-collapse">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kriteria</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Skor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($evaluation->scores ?? [] as $criterion => $score)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="px-4 py-2">{{ $criterion }}</td>
                            <td class="px-4 py-2">{{ $score }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            <p class="text-sm font-medium text-gray-700 dark:text-gray-200">Catatan</p>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $evaluation->note ?: '-' }}</p>
        </div>

        <div class="mt-5 flex items-center gap-2">
            @can('update', $evaluation)
                <a href="{{ route('staff.evaluations.edit', $evaluation) }}" class="rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Perbaiki</a>
            @endcan
            @if (auth()->user()->role === 'staf')
                <a href="{{ route('staff.evaluations.index') }}" class="rounded-lg bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80">Kembali</a>
            @endif
        </div>
    </div>
@endsection
