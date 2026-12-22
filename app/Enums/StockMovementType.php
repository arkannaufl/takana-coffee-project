<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Penerimaan = 'penerimaan';
    case Pemakaian = 'pemakaian';
    case TransferKeluar = 'transfer_keluar';
    case TransferMasuk = 'transfer_masuk';
    case Penyesuaian = 'penyesuaian';

    public function sign(): int
    {
        return in_array($this, [self::Pemakaian, self::TransferKeluar], true) ? -1 : 1;
    }

    public function label(): string
    {
        return match ($this) {
            self::Penerimaan => 'Penerimaan',
            self::Pemakaian => 'Pemakaian',
            self::TransferKeluar => 'Transfer Keluar',
            self::TransferMasuk => 'Transfer Masuk',
            self::Penyesuaian => 'Penyesuaian',
        };
    }
}
