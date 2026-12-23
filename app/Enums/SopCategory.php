<?php

namespace App\Enums;

enum SopCategory: string
{
    case Sop = 'sop';
    case Resep = 'resep';

    public function label(): string
    {
        return match ($this) {
            self::Sop => 'SOP',
            self::Resep => 'Resep',
        };
    }
}
