<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

trait LogsActivity
{
    protected static function bootLogsActivity(): void
    {
        static::created(function ($model): void {
            $model->recordActivity('create', [], $model->getAttributes());
        });

        static::updated(function ($model): void {
            $changes = collect($model->getChanges())->except(['updated_at'])->all();

            if ($changes === []) {
                return;
            }

            $old = collect($model->getOriginal())->only(array_keys($changes))->all();

            $model->recordActivity('update', $old, $changes);
        });

        static::deleted(function ($model): void {
            $model->recordActivity('delete', $model->getOriginal(), []);
        });
    }

    /**
     * Catat satu baris activity_logs untuk model ini.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    protected function recordActivity(string $action, array $old, array $new): void
    {
        $old = collect($old)->except(['updated_at', 'created_at', 'password', 'remember_token'])->all();
        $new = collect($new)->except(['updated_at', 'created_at', 'password', 'remember_token'])->all();

        if ($action === 'update' && $new === []) {
            return;
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => static::class,
            'subject_id' => $this->getKey(),
            'description' => class_basename($this).' '.match ($action) {
                'create' => 'dibuat',
                'update' => 'diperbarui',
                'delete' => 'dihapus',
                default => $action,
            },
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip' => request()->ip(),
        ]);
    }
}
