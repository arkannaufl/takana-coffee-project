@extends('layouts.app')

@section('title', 'Rekap Penilaian Karyawan | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-start sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Rekap Penilaian Karyawan</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">Hanya admin dan manager operasional. Karyawan yang dinilai tidak dapat melihat skornya.</p>
            </div>
            @can('evaluation.report')
                <x-ui.btn :href="route('exports.download', ['subject' => 'evaluations']).(request()->getQueryString() ? '?'.request()->getQueryString() : '')" variant="secondary">
                    Export XLSX
                </x-ui.btn>
            @endcan
        </div>

        <div data-card="evaluation-summary" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui.card>
                <p class="text-sm text-gray-500 dark:text-gray-400">Penilaian di halaman ini</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">{{ $summary['count'] }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-500 dark:text-gray-400">Rata-rata halaman ini</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">{{ number_format($summary['average'], 2) }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total penilaian</p>
                <p class="mt-3 text-title-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">{{ $summary['total'] }}</p>
            </x-ui.card>
        </div>

        <x-ui.card :padded="false">
            <form method="GET" data-filter="evaluation-recap"
                  class="grid grid-cols-1 gap-3 border-b border-coffee-200 p-5 dark:border-gray-800 sm:grid-cols-2 xl:grid-cols-4 xl:items-end sm:p-6">
                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Periode</span>
                    <select name="period" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua periode</option>
                        @foreach ($periods as $periodOption)
                            <option value="{{ $periodOption }}" @selected((string) $filters['period'] === $periodOption)>{{ $periodOption }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Cabang</span>
                    <select name="branch_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) $filters['branch_id'] === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-400">Karyawan</span>
                    <select name="user_id" class="h-11 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Semua karyawan</option>
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected((string) $filters['user_id'] === (string) $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="flex items-center gap-4">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">Saring</button>
                    <a href="{{ route('evaluations.index') }}" class="whitespace-nowrap text-sm font-medium text-brand-700 hover:underline dark:text-brand-300">Atur ulang</a>
                </div>
            </form>

            @if ($rows->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Belum ada penilaian pada filter ini." description="Ubah periode, cabang, atau karyawan." />
                </div>
            @else
                <x-ui.table :headers="array_merge(array_values(array_filter(array_keys($columns), fn ($header) => $header !== 'Catatan')), ['Catatan'])">
                    @foreach ($rows as $evaluation)
                        <tr data-recap-row="{{ $evaluation->id }}">
                            @foreach ($columns as $header => $column)
                                @continue($header === 'Catatan')
                                <td class="table-td">{{ $column($evaluation) }}</td>
                            @endforeach
                            <td class="table-td text-sm">
                                @if ($evaluation->note)
                                    <details>
                                        <summary class="cursor-pointer font-medium text-brand-700 dark:text-brand-300">Lihat</summary>
                                        <span class="mt-1 block">{{ $evaluation->note }}</span>
                                    </details>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="border-t border-coffee-200 p-5 dark:border-gray-800">
                    <x-ui.pagination :paginator="$rows" />
                </div>
            @endif
        </x-ui.card>
    </section>
@endsection
