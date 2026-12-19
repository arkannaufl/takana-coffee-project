<?php

test('aplikasi memakai zona waktu Jakarta', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');
});

test('berkas privat disimpan di disk local', function () {
    expect(config('filesystems.default'))->toBe('local');
});
