@extends('layouts.app')

@section('title', ($evaluation ? 'Perbaiki' : 'Isi').' Penilaian | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Penilaian Karyawan', 'url' => route('staff.evaluations.index')],
        ['label' => $evaluation ? 'Perbaiki' : 'Isi'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $evaluation ? 'Perbaiki Penilaian' : 'Isi Penilaian' }}</h3>

        @if ($errors->any())
            <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @unless ($evaluation)
            {{-- Periode menentukan daftar staf, jadi dipilih lewat GET sebelum mengisi. --}}
            <form method="GET" action="{{ route('staff.evaluations.create') }}" class="mt-4 flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="period-pilih">Periode</label>
                    <select id="period-pilih" name="period" class="rounded-lg border px-3 py-2">
                        @foreach ($periods as $periodOption)
                            <option value="{{ $periodOption }}" @selected($period === $periodOption)>{{ $periodOption }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80">Tampilkan</button>
            </form>
        @endunless

        <form method="POST"
              action="{{ $evaluation ? route('staff.evaluations.update', $evaluation) : route('staff.evaluations.store') }}"
              class="mt-4 space-y-4">
            @csrf
            @if ($evaluation)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="subject_id">Karyawan</label>
                    @if ($evaluation)
                        <input type="hidden" name="subject_id" value="{{ $evaluation->subject_id }}">
                        <input id="subject_id" type="text" value="{{ $evaluation->subject?->name }}" class="w-full rounded-lg border bg-gray-100 px-3 py-2 dark:bg-gray-800" readonly>
                    @else
                        <select id="subject_id" name="subject_id" class="w-full rounded-lg border px-3 py-2" required>
                            <option value="">Pilih karyawan</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected((int) old('subject_id') === $subject->id) @disabled($subject->evaluated)>
                                    {{ $subject->name }}{{ $subject->evaluated ? ' (sudah dinilai)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @if ($subjects->isEmpty())
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Semua staf cabang sudah dinilai pada periode ini.</p>
                        @endif
                    @endif
                    @error('subject_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="period">Periode</label>
                    @if ($evaluation)
                        <input type="hidden" name="period" value="{{ $evaluation->period }}">
                        <input id="period" type="text" value="{{ $evaluation->periodLabel() }}" class="w-full rounded-lg border bg-gray-100 px-3 py-2 dark:bg-gray-800" readonly>
                    @else
                        <input type="hidden" name="period" value="{{ $period }}">
                        <input id="period" type="text" value="{{ $period }}" class="w-full rounded-lg border bg-gray-100 px-3 py-2 dark:bg-gray-800" readonly>
                    @endif
                    @error('period')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="space-y-3">
                <p class="text-sm font-medium text-gray-700 dark:text-gray-200">Skor 1 (kurang) sampai 5 (sangat baik)</p>
                @foreach ($criteria as $criterion)
                    <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-3">
                        <label class="text-sm text-gray-700 dark:text-gray-200" for="score-{{ $loop->index }}">{{ $criterion }}</label>
                        <div class="sm:col-span-2">
                            <input id="score-{{ $loop->index }}" name="scores[{{ $criterion }}]" type="number" min="1" max="5" step="1" class="w-full rounded-lg border px-3 py-2 sm:w-32"
                                   value="{{ old('scores.'.$criterion, $evaluation?->scores[$criterion] ?? '') }}" required>
                            @error('scores.'.$criterion)
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @endforeach
                @error('scores')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="note">Catatan</label>
                <textarea id="note" name="note" rows="3" class="w-full rounded-lg border px-3 py-2" placeholder="Opsional, maksimal 1000 karakter">{{ old('note', $evaluation?->note) }}</textarea>
                @error('note')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-2">
                <button class="rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Simpan</button>
                <a href="{{ $evaluation ? route('staff.evaluations.show', $evaluation) : route('staff.evaluations.index') }}" class="rounded-lg bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80">Batal</a>
            </div>
        </form>
    </div>
@endsection