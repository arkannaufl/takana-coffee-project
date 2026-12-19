<?php

namespace Database\Seeders;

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

        User::updateOrCreate(
            ['email' => 'admin@takana.test'],
            [
                'name' => 'Admin',
                'phone' => '081200000001',
                'password' => $password,
                'role' => 'admin',
                'employee_id' => null,
                'branch' => null,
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
                'branch' => 'Rawamangun',
                'division' => 'Keuangan',
            ],
            [
                'name' => 'Manager Operasional',
                'email' => 'manager.operasional@takana.test',
                'phone' => '081200000012',
                'employee_id' => 'MGR-002',
                'branch' => 'Dago',
                'division' => 'Oprasional',
            ],
            [
                'name' => 'Manager Purchasing',
                'email' => 'manager.purchasing@takana.test',
                'phone' => '081200000013',
                'employee_id' => 'MGR-003',
                'branch' => 'Paskal',
                'division' => 'Purchasing',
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
                    'branch' => $manager['branch'],
                    'division' => $manager['division'],
                    'is_leader' => false,
                ],
            );
        }

        $branches = ['Rawamangun', 'Rawamangun', 'Rawamangun', 'Rawamangun', 'Rawamangun', 'Rawamangun', 'Rawamangun', 'Rawamangun', 'Rawamangun',
            'Dago', 'Dago', 'Dago', 'Dago', 'Dago', 'Dago', 'Dago', 'Dago', 'Dago',
            'Paskal', 'Paskal', 'Paskal', 'Paskal', 'Paskal', 'Paskal', 'Paskal', 'Paskal'];

        foreach ($branches as $index => $branch) {
            $number = $index + 1;

            User::updateOrCreate(
                ['email' => sprintf('staf.%02d@takana.test', $number)],
                [
                    'name' => sprintf('Staf %02d', $number),
                    'phone' => sprintf('0813000%04d', $number),
                    'password' => $password,
                    'role' => 'staf',
                    'employee_id' => sprintf('STF-%03d', $number),
                    'branch' => $branch,
                    'division' => null,
                    'is_leader' => $number === 1,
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
                'branch' => null,
                'division' => null,
                'is_leader' => false,
            ],
        );
    }
}
