<?php

namespace App\Modules\Facility\Adapters;

use App\Core\Contracts\AcademicSystem;
use App\Core\Contracts\Data\ClassSchedule;
use Carbon\CarbonInterface;

/**
 * Sistem akademik dummy: jadwal kuliah mingguan tetap (data sintetis).
 * Pengganti API akademik FILKOM sampai integrasi asli tersedia.
 */
class AkademikDummyAdapter implements AcademicSystem
{
    /** Hari ISO (1 = Senin) => daftar [ruang, kode MK, nama MK, kelas, mulai, selesai]. */
    private const WEEKLY = [
        1 => [
            ['F2.3', 'CIF62001', 'Rekayasa Perangkat Lunak', 'A', '07:00', '09:30'],
            ['G1.2', 'CIF61003', 'Basis Data', 'B', '09:30', '12:00'],
        ],
        2 => [
            ['F3.7', 'CIF62005', 'Interaksi Manusia dan Komputer', 'A', '07:00', '09:30'],
            ['F2.3', 'CIF61010', 'Jaringan Komputer', 'C', '12:50', '15:20'],
        ],
        3 => [
            ['F2.3', 'CIF62001', 'Rekayasa Perangkat Lunak', 'B', '09:30', '12:00'],
            ['A1.1', 'UBU60004', 'Kewirausahaan', 'A', '13:00', '15:30'],
        ],
        4 => [
            ['G1.2', 'CIF61003', 'Basis Data', 'A', '07:00', '09:30'],
            ['F3.7', 'CIF62008', 'Kecerdasan Buatan', 'B', '15:30', '18:00'],
        ],
        5 => [
            ['F2.3', 'CIF61012', 'Sistem Operasi', 'A', '07:00', '09:30'],
        ],
    ];

    public function classSchedules(CarbonInterface $date, ?string $roomCode = null): array
    {
        $rows = self::WEEKLY[$date->isoWeekday()] ?? [];

        if ($roomCode !== null) {
            $rows = array_filter($rows, fn (array $row) => $row[0] === $roomCode);
        }

        return array_values(array_map(fn (array $row) => new ClassSchedule(...$row), $rows));
    }
}
