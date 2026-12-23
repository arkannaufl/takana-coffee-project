<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

if (! function_exists('ui_text')) {
    /**
     * Terjemahan label UI dengan dua gaya placeholder sekaligus.
     *
     * Label demo memakai `{{nama}}`, sedangkan Laravel memakai `:nama`.
     * Satu helper supaya keduanya terisi tanpa mengubah isi lang/id/ui.php.
     *
     * @param  array<string, string|int|null>  $replace
     */
    function ui_text(string $key, array $replace = []): string
    {
        $text = (string) __('ui.'.$key);

        foreach ($replace as $name => $value) {
            $text = str_replace(
                ['{{'.$name.'}}', ':'.$name],
                (string) $value,
                $text,
            );
        }

        return $text;
    }
}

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
