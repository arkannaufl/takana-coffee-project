@extends('layouts.app')

@section('title', 'Detail Penilaian | Takana Coffee')

@section('content')
    <section class="max-w-3xl space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-start sm:justify-between sm:p-6">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">Penilaian karyawan</p>
                <h1 class="mt-1 text-lg font-semibold text-gray-800 dark:text-white/90">{{ $evaluation->subject?->name ?? '-' }}</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ $evaluation->subject?->branch?->name ?? '-' }} · {{ $evaluation->periodLabel() }} · Dinilai oleh {{ $evaluation->evaluator?->name ?? '-' }}
                </p>
            </div>
            <div class="sm:text-right">
                <p class="text-sm text-gray-600 dark:text-gray-400">Rata-rata</p>
                <p class="mt-1 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">{{ number_format($evaluation->total_score, 2) }}</p>
            </div>
        </div>

        <x-ui.card :padded="false" title="Rincian skor">
            <x-ui.table :headers="['Kriteria', 'Skor']">
                @foreach ($skor as $criterion => $score)
                    <tr>
                        <td class="table-td">{{ $criterion }}</td>
                        <td class="table-td table-num tabular-nums">{{ $score }}</td>
                    </tr>
                @endforeach
            </x-ui.table>

            <x-ui.pagination :paginator="$skor" />
        </x-ui.card>

        <x-ui.card title="Catatan">
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $evaluation->note ?: '-' }}</p>
        </x-ui.card>

        <div class="flex flex-wrap items-center gap-3">
            @can('update', $evaluation)
                <x-ui.btn type="button" data-modal-open="perbaiki-nilai-modal" data-url="{{ route('staff.evaluations.update', $evaluation) }}" data-method="PUT" data-title="Perbaiki Penilaian">Perbaiki</x-ui.btn>
            @endcan
            @if (auth()->user()->role === 'staf')
                <x-ui.btn :href="route('staff.evaluations.index')" variant="secondary">Kembali</x-ui.btn>
            @endif
        </div>
    </section>

    @can('update', $evaluation)
        <x-ui.form-modal id="perbaiki-nilai-modal" title="Perbaiki Penilaian" max-width="max-w-3xl" submit-label="Simpan"
                         description="Skor 1 (kurang) sampai 5 (sangat baik) per kriteria. Rata-rata dihitung dua desimal."
                         :action="route('staff.evaluations.update', $evaluation)" method="PUT" :auto-open="$errors->any()">
            @include('evaluations._fields', ['evaluation' => $evaluation, 'subjects' => collect(), 'period' => $evaluation->period])
        </x-ui.form-modal>
    @endcan
@endsection
