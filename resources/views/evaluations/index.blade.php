@extends('layouts.app')

@section('title', 'Penilaian Karyawan | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Penilaian Karyawan'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Penilaian Karyawan</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Nilai staf di cabang Anda per periode. Hasil hanya dapat dilihat admin dan manager operasional.</p>
            </div>
            <a href="{{ route('staff.evaluations.create', array_filter(['period' => $filters['period']])) }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">
                Isi Penilaian
            </a>
        </div>

        @if (session('status'))
            <p class="mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        <form method="GET" class="mt-4 flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="period">Periode</label>
                <select id="period" name="period" class="rounded-lg border px-3 py-2">
                    <option value="">Semua periode</option>
                    @foreach ($periods as $periodOption)
                        <option value="{{ $periodOption }}" @selected($filters['period'] === $periodOption)>{{ $periodOption }}</option>
                    @endforeach
                </select>
            </div>
            <button class="rounded-lg bg-brand-300 px-3 py-2 text-sm text-white">Filter</button>
        </form>

        @if ($evaluations->isEmpty())
            <p class="mt-4 text-gray-500 dark:text-gray-400">Belum ada penilaian pada periode ini.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Periode</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Karyawan</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Rata-rata</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Catatan</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($evaluations as $evaluation)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="px-4 py-2 font-medium">{{ $evaluation->periodLabel() }}</td>
                                <td class="px-4 py-2">{{ $evaluation->subject?->name ?? '-' }}</td>
                                <td class="px-4 py-2">{{ number_format($evaluation->total_score, 2) }}</td>
                                <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300">{{ \Illuminate\Support\Str::limit($evaluation->note ?? '-', 60) }}</td>
                                <td class="px-4 py-2">
                                    <a href="{{ route('staff.evaluations.show', $evaluation) }}" class="text-brand-300 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $evaluations->links() }}
        @endif
    </div>
@endsection
