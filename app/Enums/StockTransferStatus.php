<?php

namespace App\Enums;

enum StockTransferStatus: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Diterima = 'diterima';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Diterima => 'Diterima',
        };
    }

    public function isFinal(): bool
    {
        return $this !== self::Menunggu;
    }
}
