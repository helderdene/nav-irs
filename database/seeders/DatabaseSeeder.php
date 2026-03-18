<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(BarangaySeeder::class);
        $this->call(OperatorSeeder::class);
        $this->call(AdminUserSeeder::class);
        $this->call(IncidentTypeSeeder::class);
        $this->call(DemoDataSeeder::class);
    }
}
