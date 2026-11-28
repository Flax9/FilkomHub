<?php

namespace App\Core\Contracts;

use App\Core\Contracts\Data\ClassSchedule;
use Carbon\CarbonInterface;

/**
 * Akses baca-saja ke sistem akademik FILKOM (PLT-CON-05, PLT-AS-02).
 *
 * Implementasi saat ini: App\Modules\Facility\Adapters\AkademikDummyAdapter.
 * Diganti adapter API akademik asli tanpa mengubah modul pemakai.
 */
interface AcademicSystem
{
    /**
     * Jadwal kuliah pada satu tanggal, opsional disaring per kode ruang (mis. "F2.3").
     *
     * @return list<ClassSchedule>
     */
    public function classSchedules(CarbonInterface $date, ?string $roomCode = null): array;
}
