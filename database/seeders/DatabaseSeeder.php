<?php

namespace Database\Seeders;

use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Portal\Database\Seeders\PortalSeeder;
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
            PortalSeeder::class,
            AdvisorSeeder::class,
        ]);
    }
}
