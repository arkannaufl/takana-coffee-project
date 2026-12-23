<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

test('nilai default tersedia setelah seeder', function () {
    $this->seed();

    expect(setting('cuti_quota_days'))->toBe(12)
        ->and(setting('approval_threshold'))->toBe(1000000)
        ->and(setting('tidak_ada', 'cadangan'))->toBe('cadangan');
});

test('menyimpan setting menghapus cache', function () {
    $this->seed();
    expect(setting('cuti_quota_days'))->toBe(12);

    Setting::put('cuti_quota_days', 15);

    expect(setting('cuti_quota_days'))->toBe(15);
});

test('nilai setting di cache berupa array biasa, bukan model', function () {
    $this->seed();
    config(['cache.default' => 'database']);
    Cache::flush();

    setting('cuti_quota_days');

    $cached = Cache::get('setting.cuti_quota_days');

    expect($cached)->toBeArray()
        ->and($cached)->not->toBeInstanceOf(Setting::class)
        ->and($cached['value'])->toBe('12')
        ->and($cached['group'])->toBe('number');
});

test('isi cache yang tidak dikenal diabaikan lalu diisi ulang', function () {
    $this->seed();
    Cache::forever('setting.cuti_quota_days', 'basi');

    expect(setting('cuti_quota_days'))->toBe(12)
        ->and(Cache::get('setting.cuti_quota_days'))->toBeArray();
});

test('setting yang tidak ada tetap memakai nilai default walau sudah di-cache', function () {
    $this->seed();
    Cache::forget('setting.tidak_ada_sama_sekali');

    expect(setting('tidak_ada_sama_sekali', 'cadangan'))->toBe('cadangan')
        ->and(setting('tidak_ada_sama_sekali', 'cadangan lain'))->toBe('cadangan lain')
        ->and(Cache::get('setting.tidak_ada_sama_sekali'))->toBeArray();
});
