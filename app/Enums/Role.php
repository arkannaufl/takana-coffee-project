<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Staf = 'staf';
    case AdminCompro = 'admin_compro';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Manager => 'Manager',
            self::Staf => 'Staf',
            self::AdminCompro => 'Admin Compro',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Manager => 'manager.dashboard',
            self::Staf => 'staff.dashboard',
            self::AdminCompro => 'compro.dashboard',
        };
    }
}
