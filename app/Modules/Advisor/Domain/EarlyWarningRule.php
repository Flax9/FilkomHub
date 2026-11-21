<?php

namespace App\Modules\Advisor\Domain;

/**
 * Pemicu early warning (ADV-F-12, Bagian A §6.3):
 * IPK semester < 2,00; SKS tertinggal >= 12; sisa masa studi <= 2 semester.
 * Ambang awal di sini; nilai berlaku diambil dari regulation_params bila tersedia.
 */
final readonly class EarlyWarningRule
{
    public function __construct(
        public float $minIpsSemester = 2.00,
        public int $maxSksTertinggal = 12,
        public int $minSisaSemester = 2,
    ) {}

    /**
     * @return list<string> jenis peringatan yang terpicu: ips_rendah | sks_tertinggal | masa_studi
     */
    public function evaluate(float $ipsSemesterTerakhir, int $sksTertinggal, int $sisaSemester): array
    {
        $warnings = [];

        if ($ipsSemesterTerakhir < $this->minIpsSemester) {
            $warnings[] = 'ips_rendah';
        }
        if ($sksTertinggal >= $this->maxSksTertinggal) {
            $warnings[] = 'sks_tertinggal';
        }
        if ($sisaSemester <= $this->minSisaSemester) {
            $warnings[] = 'masa_studi';
        }

        return $warnings;
    }
}
