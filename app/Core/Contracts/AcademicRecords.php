<?php

namespace App\Core\Contracts;

use App\Core\Contracts\Data\AcademicProfile;
use App\Core\Contracts\Data\CourseRecord;
use App\Core\Contracts\Exceptions\AcademicSystemUnavailable;

/**
 * Akses baca-saja ke data akademik mahasiswa di sistem akademik FILKOM
 * (PLT-CON-05, PLT-AS-02, ADV-F-02).
 *
 * Dipisah dari AcademicSystem (jadwal kuliah, dipakai Facility) agar penambahan ini tidak
 * memaksa adapter Facility berubah. Implementasi saat ini:
 * App\Modules\Advisor\Adapters\AkademikRecordsDummyAdapter (data sintetis).
 */
interface AcademicRecords
{
    /**
     * Profil akademik ringkas satu mahasiswa, atau null bila NIM tidak dikenal.
     *
     * @throws AcademicSystemUnavailable bila sistem akademik tidak dapat dihubungi
     */
    public function profile(string $nim): ?AcademicProfile;

    /**
     * Riwayat seluruh mata kuliah yang pernah diambil, termasuk yang diulang.
     *
     * @return list<CourseRecord>
     *
     * @throws AcademicSystemUnavailable bila sistem akademik tidak dapat dihubungi
     */
    public function courseHistory(string $nim): array;
}
