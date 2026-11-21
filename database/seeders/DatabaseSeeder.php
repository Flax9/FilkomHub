<?php

namespace Database\Seeders;

use App\Modules\Auth\Database\Seeders\AuthSeeder;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Portal\Database\Seeders\PortalSeeder;
use Illuminate\Database\Seeder;

/** Data demo development. Semua data sintetis. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AuthSeeder::class,
            PortalSeeder::class,
            FacilitySeeder::class,
        ]);
    }
}
