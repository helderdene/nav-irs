<?php

namespace Database\Seeders;

use App\Models\Barangay;
use Illuminate\Database\Seeder;

class BarangaySeeder extends Seeder
{
    /**
     * The 18 Navotas barangays.
     *
     * @var list<string>
     */
    private const BARANGAYS = [
        'Tanza 1',
        'Tanza 2',
        'Tangos South',
        'Tangos North',
        'San Roque',
        'Daanghari',
        'San Jose',
        'Sipac-Almacen',
        'Navotas East',
        'Navotas West',
        'Bagumbayan South',
        'Bagumbayan North',
        'Bangkulasi',
        'North Bay Boulevard North',
        'North Bay Boulevard South Dagat-Dagatan',
        'North Bay Boulevard South Proper',
        'North Bay Boulevard South Kaunlaran',
        'San Rafael Village',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::BARANGAYS as $name) {
            Barangay::query()->firstOrCreate(
                ['name' => $name],
                [
                    'captain_name' => null,
                    'zone' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}
