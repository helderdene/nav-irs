<?php

use App\Models\Barangay;
use Database\Seeders\BarangaySeeder;

test('seeder creates 18 barangays', function () {
    $this->seed(BarangaySeeder::class);

    expect(Barangay::count())->toBe(18);
});

test('seeder creates barangays with correct names', function () {
    $this->seed(BarangaySeeder::class);

    $expectedNames = ['Tanza 1', 'San Roque', 'Bangkulasi', 'San Rafael Village'];

    foreach ($expectedNames as $name) {
        expect(Barangay::where('name', $name)->exists())->toBeTrue();
    }
});

test('seeder is idempotent', function () {
    $this->seed(BarangaySeeder::class);
    $this->seed(BarangaySeeder::class);

    expect(Barangay::count())->toBe(18);
});

test('all seeded barangays are active', function () {
    $this->seed(BarangaySeeder::class);

    expect(Barangay::where('is_active', false)->count())->toBe(0);
});
