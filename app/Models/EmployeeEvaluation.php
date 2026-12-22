<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['evaluator_id', 'subject_id', 'period', 'scores', 'total_score', 'note'])]
class EmployeeEvaluation extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'scores' => 'array',
            'total_score' => 'float',
        ];
    }

    /**
     * Rata-rata skor, dibulatkan dua desimal. Nol bila belum ada skor.
     *
     * @param  array<string, int|string>  $scores
     */
    public static function averageFor(array $scores): float
    {
        $values = array_map(fn ($score) => (float) $score, array_values($scores));

        if ($values === []) {
            return 0.0;
        }

        return round(array_sum($values) / count($values), 2);
    }

    public function periodLabel(): string
    {
        return Carbon::parse($this->period.'-01')->translatedFormat('M Y');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_id');
    }
}
