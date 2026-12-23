<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

if (! function_exists('setting')) {
    /**
     * Baca satu nilai setting, di-cache sebagai array biasa.
     *
     * Cache tidak boleh menyimpan model Eloquent: saat driver `database`/`file`
     * membaca ulang entri di request berikutnya kelasnya belum tentu sudah
     * dimuat, sehingga unserialize() menghasilkan `__PHP_Incomplete_Class`
     * (ErrorException "incomplete object").
     */
    function setting(string $key, mixed $default = null): mixed
    {
        $cacheKey = "setting.{$key}";

        try {
            $cached = Cache::get($cacheKey);
        } catch (Throwable) {
            // Entri lama berbentuk model terserialisasi bisa gagal dibaca.
            Cache::forget($cacheKey);
            $cached = null;
        }

        if (! is_array($cached) || ! array_key_exists('found', $cached)) {
            $record = Setting::query()->where('key', $key)->first(['value', 'group']);

            $cached = $record
                ? ['found' => true, 'value' => $record->value, 'group' => $record->group]
                : ['found' => false, 'value' => null, 'group' => 'string'];

            Cache::forever($cacheKey, $cached);
        }

        if (! $cached['found'] || $cached['value'] === null) {
            return $default;
        }

        return match ($cached['group']) {
            'number' => str_contains((string) $cached['value'], '.')
                ? (float) $cached['value']
                : (int) $cached['value'],
            'json' => json_decode((string) $cached['value'], true),
            'bool' => (bool) $cached['value'],
            default => $cached['value'],
        };
    }
}
