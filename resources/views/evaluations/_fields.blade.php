{{-- Isian penilaian dipakai halaman penuh (evaluations/form) dan modal. --}}
<div class="flex flex-col gap-5">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400" for="subject_id">Karyawan</label>
            @if ($evaluation)
                <input type="hidden" name="subject_id" value="{{ $evaluation->subject_id }}">
                <input id="subject_id" type="text" value="{{ $evaluation->subject?->name }}" readonly
                       class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            @else
                <select id="subject_id" name="subject_id" required
                        class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    <option value="">Pilih karyawan</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected((int) old('subject_id') === $subject->id) @disabled($subject->evaluated)>
                            {{ $subject->name }}{{ $subject->evaluated ? ' (sudah dinilai)' : '' }}
                        </option>
                    @endforeach
                </select>
                @if ($subjects->isEmpty())
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Semua staf cabang sudah dinilai pada periode ini.</p>
                @endif
            @endif
            @error('subject_id')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400" for="period">Periode</label>
            @if ($evaluation)
                <input type="hidden" name="period" value="{{ $evaluation->period }}">
                <input id="period" type="text" value="{{ $evaluation->periodLabel() }}" readonly
                       class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            @else
                <input type="hidden" name="period" value="{{ $period }}">
                <input id="period" type="text" value="{{ $period }}" readonly
                       class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            @endif
            @error('period')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div data-card="evaluation-scores" class="space-y-3">
        <p class="text-xs font-medium uppercase tracking-wide text-gray-600 dark:text-gray-400">Skor per kriteria</p>

        @foreach ($criteria as $criterion)
            @php $current = (string) old('scores.'.$criterion, $evaluation?->scores[$criterion] ?? ''); @endphp
            <fieldset class="rounded-xl border border-coffee-200 p-4 dark:border-gray-700">
                <legend class="px-1 text-sm font-medium text-gray-700 dark:text-gray-300">{{ $criterion }}</legend>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach (range(1, 5) as $score)
                        <label class="inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-lg border border-coffee-200 text-sm font-medium text-gray-700 transition-colors has-[:checked]:border-brand-500 has-[:checked]:bg-brand-500 has-[:checked]:text-white dark:border-gray-700 dark:text-gray-300 dark:has-[:checked]:border-brand-300 dark:has-[:checked]:bg-brand-300 dark:has-[:checked]:text-brand-950">
                            <input id="score-{{ $loop->parent->index }}-{{ $score }}" name="scores[{{ $criterion }}]" type="radio"
                                   value="{{ $score }}" class="sr-only" @checked($current === (string) $score) required>
                            <span aria-hidden="true">{{ $score }}</span>
                            <span class="sr-only">{{ $score }} untuk {{ $criterion }}</span>
                        </label>
                    @endforeach
                </div>
                @error('scores.'.$criterion)
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </fieldset>
        @endforeach

        @error('scores')
            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400" for="note">Catatan</label>
        <textarea id="note" name="note" rows="3" placeholder="Opsional, maksimal 1000 karakter"
                  class="w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 py-2.5 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ old('note', $evaluation?->note) }}</textarea>
        @error('note')
            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>
</div>
