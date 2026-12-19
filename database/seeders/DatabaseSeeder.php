<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        $branches = [
            [
                'name' => 'Rawamangun Paus',
                'address' => 'Jl. Paus Raya No. 12, Rawamangun, Jakarta Timur',
                'latitude' => -6.1930,
                'longitude' => 106.8800,
            ],
            [
                'name' => 'Rawamangun Sunan Sedayu',
                'address' => 'Jl. Sunan Sedayu No. 8, Rawamangun, Jakarta Timur',
                'latitude' => -6.1965,
                'longitude' => 106.8840,
            ],
            [
                'name' => 'Rawamangun Kayu Putih',
                'address' => 'Jl. Kayu Putih Raya No. 5, Rawamangun, Jakarta Timur',
                'latitude' => -6.1900,
                'longitude' => 106.8875,
            ],
            [
                'name' => 'Rawamangun Pemuda',
                'address' => 'Jl. Pemuda No. 21, Rawamangun, Jakarta Timur',
                'latitude' => -6.1990,
                'longitude' => 106.8830,
            ],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(
                ['name' => $branch['name']],
                $branch + ['radius_m' => 150, 'is_active' => true],
            );
        }

        $this->call(SettingsSeeder::class);

        User::updateOrCreate(
            ['email' => 'admin@takana.test'],
            [
                'name' => 'Admin',
                'phone' => '081200000001',
                'password' => $password,
                'role' => 'admin',
                'employee_id' => null,
                'division' => null,
                'is_leader' => false,
            ],
        );

        $managers = [
            [
                'name' => 'Manager Keuangan',
                'email' => 'manager.keuangan@takana.test',
                'phone' => '081200000011',
                'employee_id' => 'MGR-001',
                'division' => 'keuangan',
            ],
            [
                'name' => 'Manager Operasional',
                'email' => 'manager.operasional@takana.test',
                'phone' => '081200000012',
                'employee_id' => 'MGR-002',
                'division' => 'operasional',
            ],
            [
                'name' => 'Manager Purchasing',
                'email' => 'manager.purchasing@takana.test',
                'phone' => '081200000013',
                'employee_id' => 'MGR-003',
                'division' => 'purchasing',
            ],
        ];

        foreach ($managers as $manager) {
            User::updateOrCreate(
                ['email' => $manager['email']],
                [
                    'name' => $manager['name'],
                    'phone' => $manager['phone'],
                    'password' => $password,
                    'role' => 'manager',
                    'employee_id' => $manager['employee_id'],
                    'division' => $manager['division'],
                    'is_leader' => false,
                ],
            );
        }

        User::updateOrCreate(
            ['email' => 'admin.compro@takana.test'],
            [
                'name' => 'Admin Compro',
                'phone' => '081200000021',
                'password' => $password,
                'role' => 'admin_compro',
                'employee_id' => 'ADM-CMP-001',
                'division' => null,
                'is_leader' => false,
            ],
        );
    }
}
