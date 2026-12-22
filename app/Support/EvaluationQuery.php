<?php

namespace App\Support;

use App\Models\EmployeeEvaluation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EvaluationQuery
{
    /**
     * Kriteria penilaian aktif. Satu-satunya tempat daftar ini dibaca.
     *
     * @return array<int, string>
     */
    public static function criteria(): array
    {
        $raw = setting('evaluation_criteria', []);

        $criteria = collect(is_array($raw) ? $raw : [])
            ->map(fn ($criterion) => is_string($criterion) ? trim($criterion) : '')
            ->filter(fn (string $criterion) => $criterion !== '')
            ->unique()
            ->values()
            ->all();

        return $criteria === [] ? self::defaultCriteria() : $criteria;
    }

    /**
     * @return array<int, string>
     */
    public static function defaultCriteria(): array
    {
        return ['Kedisiplinan', 'Kualitas Kerja', 'Kerja Sama', 'Inisiatif', 'Kehadiran'];
    }

    /**
     * Validasi periode `Y-m`; nilai tidak sah atau bulan masa depan jatuh ke bulan berjalan.
     */
    public static function period(?string $period): string
    {
        $current = Carbon::now()->format('Y-m');

        if ($period === null || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) !== 1) {
            return $current;
        }

        return $period > $current ? $current : $period;
    }

    /**
     * Dua belas bulan terakhir sampai bulan berjalan, urut menurun.
     *
     * @return array<int, string>
     */
    public static function periods(): array
    {
        $start = Carbon::now()->startOfMonth();

        return collect(range(0, 11))
            ->map(fn (int $back) => $start->copy()->subMonths($back)->format('Y-m'))
            ->all();
    }

    /**
     * Staf aktif di cabang leader, tanpa dirinya dan tanpa manager.
     *
     * @return Collection<int, User>
     */
    public static function subjectsFor(User $leader, string $period): Collection
    {
        return User::query()
            ->where('role', 'staf')
            ->where('is_active', true)
            ->where('branch_id', $leader->branch_id)
            ->whereKeyNot($leader->id)
            ->withExists(['evaluationsReceived as evaluated' => fn ($query) => $query
                ->where('evaluator_id', $leader->id)
                ->where('period', $period)])
            ->orderBy('name')
            ->get();
    }

    /**
     * Daftar penilaian yang ditulis seorang leader.
     *
     * Tanpa filter, tampilan dibatasi ke bulan berjalan (plan T1): daftar adalah
     * pekerjaan periode ini, bukan riwayat seluruh masa. Periode lain lewat filter.
     */
    public static function forLeader(User $leader, Request $request): Builder
    {
        return self::withSubjectName(EmployeeEvaluation::query()->where('evaluator_id', $leader->id))
            ->where('period', EvaluationQuery::period($request->input('period')))
            ->when($request->filled('subject_id'), fn ($query) => $query->where('subject_id', $request->integer('subject_id')))
            ->orderByDesc('period')
            ->orderBy('subject_name');
    }

    /**
     * Rekap semua penilaian untuk admin & manager operasional.
     */
    public static function recap(Request $request): Builder
    {
        return self::withSubjectName(EmployeeEvaluation::query()->with(['evaluator', 'subject.branch']))
            ->when($request->filled('period'), fn ($query) => $query->where('period', EvaluationQuery::period($request->input('period'))))
            ->when($request->filled('branch_id'), fn ($query) => $query->whereHas('subject', fn ($subject) => $subject->where('branch_id', $request->integer('branch_id'))))
            ->when($request->filled('user_id'), fn ($query) => $query->where('subject_id', $request->integer('user_id')))
            ->orderByDesc('period')
            ->orderBy('subject_name');
    }

    /**
     * Join nama subjek supaya urutan bisa `subject.name` tanpa memuat semua baris.
     *
     * `with()` tidak menghasilkan join, jadi `orderBy('users.name')` akan gagal
     * pada query yang tidak menyertakan tabel `users`.
     */
    private static function withSubjectName(Builder $query): Builder
    {
        return $query
            ->join('users as subjects', 'subjects.id', '=', 'employee_evaluations.subject_id')
            ->select('employee_evaluations.*')
            ->addSelect('subjects.name as subject_name');
    }

    /**
     * Semua kriteria yang pernah dipakai menyimpan skor.
     *
     * Ruling 2: kriteria disimpan sebagai kunci di `scores`, bukan disalin ke tabel,
     * sehingga rekap periode lama tetap menampilkan aspek yang dulu dinilai
     * meski `settings.evaluation_criteria` sudah berubah.
     *
     * @return array<int, string>
     */
    public static function storedCriteria(): array
    {
        return EmployeeEvaluation::query()
            ->pluck('scores')
            ->flatMap(fn ($scores) => is_array($scores) ? array_keys($scores) : [])
            ->map(fn ($criterion) => is_string($criterion) ? trim($criterion) : '')
            ->filter(fn (string $criterion) => $criterion !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Kolom tabel rekap sekaligus kolom export: header => closure baris.
     *
     * Kriteria aktif didahulukan, lalu aspek lama yang masih tersimpan di baris mana pun.
     *
     * @return array<string, callable(EmployeeEvaluation): (string|int|float)>
     */
    public static function columns(): array
    {
        $columns = [
            'Periode' => fn (EmployeeEvaluation $evaluation) => $evaluation->period,
            'Cabang' => fn (EmployeeEvaluation $evaluation) => $evaluation->subject?->branch?->name ?? '-',
            'Karyawan' => fn (EmployeeEvaluation $evaluation) => $evaluation->subject?->name ?? '-',
            'Penilai' => fn (EmployeeEvaluation $evaluation) => $evaluation->evaluator?->name ?? '-',
        ];

        $criteria = array_values(array_unique(array_merge(self::criteria(), self::storedCriteria())));

        foreach ($criteria as $criterion) {
            $columns[$criterion] = fn (EmployeeEvaluation $evaluation) => $evaluation->scores[$criterion] ?? '-';
        }

        $columns['Rata-rata'] = fn (EmployeeEvaluation $evaluation) => $evaluation->total_score;
        $columns['Catatan'] = fn (EmployeeEvaluation $evaluation) => $evaluation->note ?? '-';

        return $columns;
    }
}
