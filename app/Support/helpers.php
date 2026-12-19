<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        $setting = Cache::rememberForever(
            "setting.{$key}",
            fn () => Setting::query()->where('key', $key)->first(),
        );

        if (! $setting || $setting->value === null) {
            return $default;
        }

        return match ($setting->group) {
            'number' => str_contains((string) $setting->value, '.')
                ? (float) $setting->value
                : (int) $setting->value,
            'json' => json_decode((string) $setting->value, true),
            'bool' => (bool) $setting->value,
            default => $setting->value,
        };
    }
}
