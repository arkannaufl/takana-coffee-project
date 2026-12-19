<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

trait LogsActivity
{
    protected static function bootLogsActivity(): void
    {
        static::updated(function ($model): void {
            $changes = collect($model->getChanges())
                ->except(['updated_at'])
                ->all();

            if ($changes === []) {
                return;
            }

            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'update',
                'subject_type' => $model::class,
                'subject_id' => $model->getKey(),
                'description' => class_basename($model).' diperbarui',
                'old_values' => collect($model->getOriginal())
                    ->only(array_keys($changes))
                    ->all(),
                'new_values' => $changes,
                'ip' => request()->ip(),
            ]);
        });
    }
}
