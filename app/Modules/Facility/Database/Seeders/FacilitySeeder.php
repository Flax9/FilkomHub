<?php

namespace App\Modules\Facility\Database\Seeders;

use App\Modules\Facility\Models\Room;
use Illuminate\Database\Seeder;

/** Ruang contoh (data sintetis). */
class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            ['F2.3', 'Ruang kelas', 'Gedung F', 2, 48],
            ['F3.7', 'Ruang kelas', 'Gedung F', 3, 40],
            ['G1.2', 'Laboratorium komputasi', 'Gedung G', 1, 36],
            ['A1.1', 'Ruang seminar', 'Gedung A', 1, 120],
        ];

        foreach ($rooms as [$code, $name, $building, $floor, $capacity]) {
            Room::query()->updateOrCreate(
                ['code' => $code],
                compact('name', 'building', 'floor', 'capacity'),
            );
        }
    }
}
