<?php

namespace App\Core\Contracts\Data;

/**
 * Satu pengambilan mata kuliah oleh mahasiswa (data baca-saja).
 * Mata kuliah yang diulang muncul sebagai beberapa record dengan semester berbeda.
 */
final readonly class CourseRecord
{
    public function __construct(
        public string $courseCode,  // mis. "CIF61001"
        public string $courseName,
        public int $credits,        // SKS
        public int $semesterTaken,  // semester ke- saat diambil
        public ?string $grade,      // A, B+, B, C+, C, D+, D, E; null bila belum keluar
    ) {}
}
