<?php

use App\Models\Setting;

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
