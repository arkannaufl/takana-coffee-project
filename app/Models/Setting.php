<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    protected static function booted(): void
    {
        static::saved(fn (self $setting) => Cache::forget("setting.{$setting->key}"));
        static::deleted(fn (self $setting) => Cache::forget("setting.{$setting->key}"));
    }

    public static function put(string $key, mixed $value): void
    {
        $existing = static::query()->where('key', $key)->first();

        $group = $existing?->group ?? match (true) {
            is_array($value) => 'json',
            is_bool($value) => 'bool',
            is_numeric($value) => 'number',
            default => 'string',
        };

        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => match ($group) {
                    'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
                    'bool' => $value ? '1' : '0',
                    default => (string) $value,
                },
                'group' => $group,
            ],
        );

        Cache::forget("setting.{$key}");
    }
}
