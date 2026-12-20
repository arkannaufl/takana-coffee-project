<?php

namespace App\Enums;

enum ItemUnit: string
{
    case Kg = 'kg';
    case Gram = 'gram';
    case Liter = 'liter';
    case Mililiter = 'ml';
    case Pcs = 'pcs';
    case Dus = 'dus';
    case Pack = 'pack';

    public function label(): string
    {
        return match ($this) {
            self::Kg => 'Kilogram',
            self::Gram => 'Gram',
            self::Liter => 'Liter',
            self::Mililiter => 'Mililiter',
            self::Pcs => 'Pcs',
            self::Dus => 'Dus',
            self::Pack => 'Pack',
        };
    }
}
