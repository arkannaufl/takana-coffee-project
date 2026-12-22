@extends('layouts.app')

@section('title', 'Rekap Penilaian Karyawan | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Rekap Penilaian Karyawan'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Rekap Penilaian Karyawan</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Hanya admin dan manager operasional. Karyawan yang dinilai tidak dapat melihat skornya.</p>
            </div>
            @can('evaluation.report')
                <a href="{{ route('exports.download', ['subject' => 'evaluations']) }}{{ request()->getQueryString() ? '?'.request()->getQueryString() : '' }}"
                   class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                    Export XLSX
                </a>
            @endcan
        </div>

        @if (session('status'))
            <p class="mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Penilaian di halaman ini</p>
                <p class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white/90">{{ $summary['count'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Rata-rata halaman ini</p>
                <p class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white/90">{{ number_format($summary['average'], 2) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total penilaian</p>
                <p class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white/90">{{ $summary['total'] }}</p>
            </div>
        </div>

        <form method="GET" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <select name="period" class="rounded-lg border px-3 py-2">
                <option value="">Semua periode</option>
                @foreach ($periods as $periodOption)
                    <option value="{{ $periodOption }}" @selected((string) $filters['period'] === $periodOption)>{{ $periodOption }}</option>
                @endforeach
            </select>
            <select name="branch_id" class="rounded-lg border px-3 py-2">
                <option value="">Semua cabang</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) $filters['branch_id'] === (string) $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
            <select name="user_id" class="rounded-lg border px-3 py-2">
                <option value="">Semua karyawan</option>
                @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected((string) $filters['user_id'] === (string) $subject->id)>{{ $subject->name }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-brand-300 px-3 py-2 text-sm text-white">Filter</button>
        </form>

        @if ($rows->isEmpty())
            <p class="mt-4 text-gray-500 dark:text-gray-400">Belum ada penilaian pada filter ini.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            @foreach ($columns as $header => $column)
                                @continue($header === 'Catatan')
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">{{ $header }}</th>
                            @endforeach
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $evaluation)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                @foreach ($columns as $header => $column)
                                    @continue($header === 'Catatan')
                                    <td class="px-4 py-2">{{ $column($evaluation) }}</td>
                                @endforeach
                                <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300">
                                    @if ($evaluation->note)
                                        <details>
                                            <summary class="cursor-pointer text-brand-300">Lihat</summary>
                                            <span class="mt-1 block">{{ $evaluation->note }}</span>
                                        </details>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $rows->links() }}
        @endif
    </div>
@endsection
