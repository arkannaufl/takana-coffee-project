<?php

namespace App\Enums;

enum PurchaseStatus: string
{
    case Menunggu = 'menunggu';
    case DisetujuiSebagian = 'disetujui_sebagian';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Diterima = 'diterima';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::DisetujuiSebagian => 'Disetujui Sebagian',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Diterima => 'Diterima',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function isFinal(): bool
    {
        return $this !== self::Menunggu;
    }
}
