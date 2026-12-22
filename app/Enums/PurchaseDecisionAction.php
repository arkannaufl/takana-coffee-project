<?php

namespace App\Enums;

enum PurchaseDecisionAction: string
{
    case Setuju = 'setuju';
    case SetujuSebagain = 'setuju_sebagian';
    case Tolak = 'tolak';

    public function label(): string
    {
        return match ($this) {
            self::Setuju => 'Setuju',
            self::SetujuSebagain => 'Setuju Sebagian',
            self::Tolak => 'Tolak',
        };
    }
}
