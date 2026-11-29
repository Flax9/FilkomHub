<?php

namespace Database\Seeders;

use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use Illuminate\Database\Seeder;

/**
 * Seeder idempoten: aman dijalankan berulang (dipakai juga saat container app start).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            FacilitySeeder::class,
            AdvisorSeeder::class,
        ]);
    }
}
