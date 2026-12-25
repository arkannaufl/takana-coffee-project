<?php

namespace App\Support;

/**
 * Ukuran halaman untuk semua tabel daftar.
 *
 * Nilai diambil dari query `per_page` dan dibatasi ke pilihan yang tersedia
 * (10/15/25/50); nilai lain jatuh ke default supaya tautan pagination tidak
 * bisa dipakai untuk menarik ribuan baris sekaligus.
 */
final class PerPage
{
    /** @var list<int> */
    public const OPTIONS = [10, 15, 25, 50];

    public const DEFAULT = 10;

    public static function resolve(): int
    {
        $nilai = (int) request()->query('per_page', (string) self::DEFAULT);

        return in_array($nilai, self::OPTIONS, true) ? $nilai : self::DEFAULT;
    }
}
