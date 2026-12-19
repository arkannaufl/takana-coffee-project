<?php

namespace App\Enums;

enum StaffMenu: string
{
    case PemakaianStok = 'pemakaian_stok';
    case PengajuanPembelian = 'pengajuan_pembelian';
    case TukarShift = 'tukar_shift';
    case LogAktivitas = 'log_aktivitas';
    case PenilaianKaryawan = 'penilaian_karyawan';

    public function label(): string
    {
        return match ($this) {
            self::PemakaianStok => 'Pemakaian Stok',
            self::PengajuanPembelian => 'Pengajuan Pembelian',
            self::TukarShift => 'Tukar Shift',
            self::LogAktivitas => 'Log Aktivitas',
            self::PenilaianKaryawan => 'Penilaian Karyawan',
        };
    }
}
