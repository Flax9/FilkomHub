<?php

namespace App\Core\Contracts\Data;

/**
 * Profil akademik ringkas dari sistem akademik (data baca-saja).
 */
final readonly class AcademicProfile
{
    public function __construct(
        public string $nim,
        public string $prodi,          // mis. "Teknik Informatika"
        public int $angkatan,          // mis. 2023
        public string $curriculumCode, // mis. "TIF-2020"
        public int $currentSemester,   // semester yang sedang berjalan, mulai 1
    ) {}
}
