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
            ['F2.3', 'CIF61005', 'Pemrograman Lanjut', 'TI-B', '10:00', '12:30'],
            ['G1.4', 'CIF61001', 'Praktikum Algoritma', 'TI-C', '07:00', '09:30'],
            ['G1.4', 'CSI62004', 'Praktikum Pemrograman Web', 'SI-A', '13:00', '15:30'],
        ],
        2 => [
            ['F2.3', 'CIF61003', 'Basis Data', 'TI-A', '07:00', '09:30'],
            ['C1.2', 'CIF62005', 'Interaksi Manusia dan Komputer', 'TI-A', '09:30', '12:00'],
        ],
        3 => [
            ['A2.5', 'UBU60010', 'Kuliah Umum Etika Profesi', 'Umum', '09:30', '12:00'],
            ['F2.3', 'CIF62001', 'Rekayasa Perangkat Lunak', 'TI-B', '13:00', '15:30'],
        ],
        4 => [
            ['G1.4', 'CIF61003', 'Praktikum Basis Data', 'TI-A', '07:00', '09:30'],
            ['F2.3', 'CIF62008', 'Kecerdasan Buatan', 'TI-C', '15:30', '18:00'],
        ],
        5 => [
            ['F2.3', 'CIF61012', 'Sistem Operasi', 'TI-A', '07:00', '09:30'],
            ['E3.2', 'CIF63001', 'Seminar Proposal Skripsi', 'TI', '13:00', '15:00'],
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
