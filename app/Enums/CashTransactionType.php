<?php

namespace App\Enums;

enum CashTransactionType: string
{
    case Masuk = 'masuk';
    case Keluar = 'keluar';

    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Kas Masuk',
            self::Keluar => 'Kas Keluar',
        };
    }
}
