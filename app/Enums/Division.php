<?php

namespace App\Enums;

enum Division: string
{
    case Operasional = 'operasional';
    case Keuangan = 'keuangan';
    case Purchasing = 'purchasing';

    public function label(): string
    {
        return match ($this) {
            self::Operasional => 'Operasional',
            self::Keuangan => 'Keuangan',
            self::Purchasing => 'Purchasing',
        };
    }
}
