<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Item;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Collection;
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
        $this->call(CashSeeder::class);

        foreach ([
            ['name' => 'Pagi', 'start_time' => '07:00', 'end_time' => '16:00', 'crosses_midnight' => false],
            ['name' => 'Siang', 'start_time' => '11:00', 'end_time' => '20:00', 'crosses_midnight' => false],
            ['name' => 'Malam', 'start_time' => '20:00', 'end_time' => '00:00', 'crosses_midnight' => true],
        ] as $shift) {
            Shift::updateOrCreate(['name' => $shift['name']], $shift);
        }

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

        $branchModels = Branch::query()->orderBy('id')->get();
        // Semua manager demo ditempatkan di cabang pertama agar alur cuti/presensi punya cabang nyata.
        User::query()
            ->whereIn('email', [
                'manager.keuangan@takana.test',
                'manager.operasional@takana.test',
                'manager.purchasing@takana.test',
            ])
            ->update(['branch_id' => $branchModels->first()?->id]);

        foreach ($branchModels->values() as $branchIndex => $branchModel) {
            foreach (range(1, 3) as $staffNumber) {
                $isLeader = $staffNumber === 1;
                $email = "staf.{$branchIndex}.{$staffNumber}@takana.test";

                User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => ($isLeader ? 'Leader ' : 'Staf ').$branchModel->name.' '.$staffNumber,
                        'phone' => sprintf('0812000%06d', $branchIndex * 10 + $staffNumber),
                        'password' => $password,
                        'role' => 'staf',
                        'branch_id' => $branchModel->id,
                        'employee_id' => sprintf('STF-%d%d', $branchIndex + 1, $staffNumber),
                        'division' => null,
                        'is_leader' => $isLeader,
                        'staff_menus' => $isLeader
                            ? ['pemakaian_stok', 'tukar_shift', 'penilaian_karyawan']
                            : ['pemakaian_stok', 'tukar_shift'],
                        'is_active' => true,
                    ],
                );
            }
        }

        $items = [
            ['name' => 'Susu UHT', 'unit' => 'liter', 'package_qty' => 12, 'package_price' => 180000, 'min_stock' => 24],
            ['name' => 'Biji Arabika', 'unit' => 'kg', 'package_qty' => 1, 'package_price' => 250000, 'min_stock' => 10],
            ['name' => 'Cup 12oz', 'unit' => 'pcs', 'package_qty' => 1000, 'package_price' => 750000, 'min_stock' => 500],
            ['name' => 'Gula Pasir', 'unit' => 'kg', 'package_qty' => 1, 'package_price' => 18000, 'min_stock' => 20],
            ['name' => 'Sirup Vanila', 'unit' => 'liter', 'package_qty' => 1, 'package_price' => 95000, 'min_stock' => 12],
            ['name' => 'Matcha Powder', 'unit' => 'kg', 'package_qty' => 1, 'package_price' => 420000, 'min_stock' => 3],
            ['name' => 'Es Batu', 'unit' => 'kg', 'package_qty' => 1, 'package_price' => 8000, 'min_stock' => 30],
            ['name' => 'Plastik Takeaway', 'unit' => 'pcs', 'package_qty' => 100, 'package_price' => 45000, 'min_stock' => 1000],
        ];

        foreach ($items as $item) {
            // model events disabled during seeding, so unit_price is set explicitly
            $item['unit_price'] = round($item['package_price'] / $item['package_qty'], 2);

            Item::updateOrCreate(
                ['name' => $item['name']],
                $item + ['is_active' => true],
            );
        }

        $this->seedDemoStock($branchModels);
    }

    /**
     * Stok awal demo lewat penyesuaian (tidak ada tipe saldo_awal).
     * Idempoten: hanya menulis bila belum ada movement catatan "Stok awal demo".
     */
    private function seedDemoStock(Collection $branches): void
    {
        $admin = User::query()->where('email', 'admin@takana.test')->first();

        if ($admin === null) {
            return;
        }

        $stock = app(StockService::class);

        foreach ($branches as $branch) {
            foreach (Item::query()->where('is_active', true)->orderBy('id')->get() as $item) {
                $exists = StockMovement::query()
                    ->where('branch_id', $branch->id)
                    ->where('item_id', $item->id)
                    ->where('note', 'Stok awal demo')
                    ->exists();

                if ($exists) {
                    continue;
                }

                // Setengah dari min_stock + sedikit di atasnya supaya dashboard menipis punya contoh.
                $qty = max(1.0, round((float) $item->min_stock * 1.5, 3));

                $stock->adjust($branch->id, $item->id, $qty, 'tambah', 'Stok awal demo', $admin);
            }
        }
    }
}
