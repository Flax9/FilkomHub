<?php

namespace App\Shared\Akademik;

/** Data contoh sistem akademik (sintetis), sama dengan prototipe Tahap 4. */
final class DummyAkademikAdapter implements AkademikAdapter
{
    public function classSchedules(): array
    {
        $semester = '2026/2027 Ganjil';

        return [
            ['ruang' => 'F2.3', 'hari' => 1, 'mulai' => '10:00', 'selesai' => '12:30', 'mata_kuliah' => 'Pemrograman Lanjut (TI-B)', 'semester' => $semester],
            ['ruang' => 'F2.3', 'hari' => 2, 'mulai' => '07:00', 'selesai' => '09:30', 'mata_kuliah' => 'Basis Data (TI-A)', 'semester' => $semester],
            ['ruang' => 'G1.4', 'hari' => 1, 'mulai' => '07:00', 'selesai' => '09:30', 'mata_kuliah' => 'Praktikum Algoritma (TI-C)', 'semester' => $semester],
            ['ruang' => 'G1.4', 'hari' => 1, 'mulai' => '13:00', 'selesai' => '15:30', 'mata_kuliah' => 'Praktikum Pemrograman Web (SI-A)', 'semester' => $semester],
            ['ruang' => 'A2.5', 'hari' => 3, 'mulai' => '09:30', 'selesai' => '12:00', 'mata_kuliah' => 'Kuliah Umum Etika Profesi', 'semester' => $semester],
        ];
    }

    public function academicProfile(string $nim): ?array
    {
        $profiles = [
            '235150200111042' => ['nim' => '235150200111042', 'ipk' => 3.41, 'sks_lulus' => 84, 'semester' => 5, 'skm' => 28, 'prodi' => 'Teknik Informatika'],
            '225150400111015' => ['nim' => '225150400111015', 'ipk' => 2.88, 'sks_lulus' => 102, 'semester' => 7, 'skm' => 61, 'prodi' => 'Sistem Informasi'],
        ];

        return $profiles[$nim] ?? null;
    }
}
