<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

/**
 * Memecah kumpulan baris (array/Collection) menjadi halaman tanpa query baru.
 *
 * Dipakai tabel laporan dan tabel anak yang datanya sudah dihitung lebih dulu,
 * misalnya rekap bulanan atau rincian penilaian. `namaHalaman` dipakai ketika
 * satu halaman memuat beberapa tabel supaya nomor halamannya tidak saling
 * menimpa.
 */
final class Tabel
{
    public static function dari(iterable $baris, string $namaHalaman = 'page'): LengthAwarePaginator
    {
        $koleksi = collect($baris)->values();
        $perHalaman = PerPage::resolve();
        $halaman = Paginator::resolveCurrentPage($namaHalaman, 1);

        return new LengthAwarePaginator(
            $koleksi->forPage($halaman, $perHalaman)->values(),
            $koleksi->count(),
            $perHalaman,
            $halaman,
            [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => $namaHalaman,
                'query' => request()->query(),
            ],
        );
    }
}
