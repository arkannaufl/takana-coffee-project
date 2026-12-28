@extends('layouts.app')

@section('title', 'Penilaian Karyawan | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Penilaian Karyawan</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Nilai staf di cabang Anda per periode. Hasil hanya dapat dilihat admin dan manager operasional.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.stat-inline :count="$evaluations->total()" label="penilaian tercatat" icon="star" />
            </div>
        </div>

        <x-ui.card :padded="false">
            <form method="GET" data-filter="evaluations" class="flex flex-col gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:p-6">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-[repeat(auto-fit,minmax(9.5rem,1fr))] xl:items-end">

                <label class="flex min-w-40 flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Periode</span>
                    <select id="period" name="period"
                            class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        @foreach ($periods as $periodOption)
                            <option value="{{ $periodOption }}" @selected(\App\Support\EvaluationQuery::period($filters['period']) === $periodOption)>{{ $periodOption }}</option>
                        @endforeach
                    </select>
                </label>
                    </div>
                    <x-ui.filter-actions :reset="route('evaluations.index')">
                    @can('evaluation.createAny')
                        <x-ui.btn type="button" data-modal-open="nilai-modal" data-url="{{ route('staff.evaluations.store') }}" data-title="Isi Penilaian">Isi Penilaian</x-ui.btn>
                    @endcan
                </x-ui.filter-actions>
            </form>

            @if ($evaluations->isEmpty())
                <div class="p-5">
                    <x-ui.empty ilustrasi="orang" title="Belum ada penilaian pada periode ini." description="Isi penilaian untuk staf cabang Anda." />
                </div>
            @else
                <x-ui.table :headers="['Periode', 'Karyawan', 'Rata-rata', 'Catatan', 'Aksi']">
                    @foreach ($evaluations as $evaluation)
                        <tr data-evaluation-row="{{ $evaluation->id }}">
                            <td class="table-td whitespace-nowrap font-medium">{{ $evaluation->periodLabel() }}</td>
                            <td class="table-td">{{ $evaluation->subject?->name ?? '-' }}</td>
                            <td class="table-td table-num tabular-nums">{{ number_format($evaluation->total_score, 2) }}</td>
                            <td class="table-td text-sm">{{ \Illuminate\Support\Str::limit($evaluation->note ?? '-', 60) }}</td>
                            <td class="table-td whitespace-nowrap">
                                <a href="{{ route('staff.evaluations.show', $evaluation) }}"
                                   class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-3 text-xs font-medium">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$evaluations" />
            @endif
        </x-ui.card>
    </section>

    @can('evaluation.createAny')
        <x-ui.form-modal id="nilai-modal" title="Isi Penilaian" max-width="max-w-3xl" submit-label="Simpan"
                         description="Skor 1 (kurang) sampai 5 (sangat baik) per kriteria. Rata-rata dihitung dua desimal."
                         :action="route('staff.evaluations.store')" :auto-open="$errors->any()">
            @include('evaluations._fields', ['evaluation' => null])
        </x-ui.form-modal>
    @endcan
@endsection
