<?php

namespace Database\Seeders;

use App\Models\CashAccount;
use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class CashSeeder extends Seeder
{
    public function run(): void
    {
        ExpenseCategory::query()->firstOrCreate(
            ['code' => '1.2'],
            ['name' => 'Beli Barang', 'is_system' => true, 'is_active' => true],
        );

        foreach (['BCA' => 'bank', 'BRI' => 'bank', 'Cash' => 'cash'] as $name => $type) {
            CashAccount::query()->firstOrCreate(
                ['name' => $name],
                ['type' => $type, 'opening_balance' => 0, 'opening_date' => now()->toDateString(), 'is_active' => true],
            );
        }
    }
}
